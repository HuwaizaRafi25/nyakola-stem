@extends('layouts.app')
@php $title ??= 'Kotak Surat · NYAKOLA'; @endphp

@section('content')
@php
    $isSystem = ($scope ?? 'pribadi') === 'sistem';
    $unreadIds = $unreadIds ?? [];
    $personalCount = $personalCount ?? 0;
    $systemCount = $systemCount ?? 0;
    $search = $search ?? '';
    $catLabel = fn ($c) => [
        'welcome' => 'Selamat datang', 'forum_reply' => 'Balai Karsa', 'mentor_reply' => 'Dari mentor',
        'module_approval' => 'Tinjauan modul', 'ruang_bersama' => 'Ruang Bersama', 'spaced_repetition_report' => 'Rapor belajar',
    ][$c] ?? 'Info';
@endphp
<div
    class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-8"
    x-data="{
        activeId: {{ $emails->first()?->id ?? 'null' }},
        selectMail(id) {
            this.activeId = id;
            if (window.innerWidth < 1024) {
                this.$nextTick(() => {
                    const el = document.getElementById('email-detail-panel');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
        }
    }"
>
    {{-- Semua peran kembali lewat navbar. Admin punya saklar kotak surat pribadi dan sistem. --}}
    @if($user->isAdmin())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('emails.index') }}" class="inline-flex items-center min-h-11 px-4 py-2 rounded-full text-xs font-bold transition {{ ! $isSystem ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hc-ink' }}">
                Kotak suratku ({{ $personalCount }})
            </a>
            <a href="{{ route('emails.index', ['cakupan' => 'sistem']) }}" class="inline-flex items-center min-h-11 px-4 py-2 rounded-full text-xs font-bold transition {{ $isSystem ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hc-ink' }}">
                Log email sistem ({{ $systemCount }})
            </a>
        </div>
        @if($isSystem)
            <form method="GET" action="{{ route('emails.index') }}" class="flex gap-2">
                <input type="hidden" name="cakupan" value="sistem">
                <input type="search" name="cari" value="{{ $search }}" placeholder="Cari penerima atau subjek..." class="nyakola-input text-xs w-56">
                <button type="submit" class="min-h-11 px-4 rounded-full nyakola-btn-secondary text-xs">Cari</button>
                @if($search)
                    <a href="{{ route('emails.index', ['cakupan' => 'sistem']) }}" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/15 text-xs font-semibold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Reset</a>
                @endif
            </form>
        @endif
    </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-4">
            <x-nyakola-art name="bara-reading" alt="" class="w-16 h-16 shrink-0 hidden sm:block" />
            <div class="space-y-1.5">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    {{ $isSystem ? 'Log email sistem' : 'Kotak Surat' }}
                </h1>
                <p class="text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    {{ $isSystem
                        ? 'Semua email yang dikirim NYAKOLA ke seluruh pengguna, untuk memeriksa pengiriman.'
                        : 'Rapor belajar, balasan untuk pertanyaanmu, pengingat Ruang Bersama, dan kabar lain dari NYAKOLA.' }}
                </p>
            </div>
        </div>
        @if(count($unreadIds))
            <span class="px-4 py-2 rounded-full bg-nyakola-yellow text-nyakola-forest text-xs font-bold shrink-0">{{ count($unreadIds) }} surat baru</span>
        @endif
    </div>

    @if($emails->isEmpty())
        <div class="nyakola-surface rounded-[2rem] p-12 text-center space-y-4 hc-panel">
            <div class="w-20 h-20 mx-auto">
                <x-nyakola-art name="bara-curious" alt="Belum ada surat" class="w-full h-full" />
            </div>
            <p class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $search ? 'Tidak ada email yang cocok' : 'Belum ada surat' }}</p>
            @if($user->isAdmin() && ! $isSystem && $systemCount > 0)
                <p class="text-sm text-nyakola-forest/70 max-w-lg mx-auto hc-muted">Belum ada surat pribadi untuk akun admin ini. Seluruh {{ $systemCount }} catatan email yang dikirim sistem ke siswa dan mentor ada di Log email sistem.</p>
                <a href="{{ route('emails.index', ['cakupan' => 'sistem']) }}" class="inline-flex items-center min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">Buka Log email sistem ({{ $systemCount }})</a>
            @else
                <p class="text-sm text-nyakola-forest/70 max-w-lg mx-auto hc-muted">Surat muncul di sini saat ada yang membalas pertanyaanmu, saat kamu mendaftar sesi Ruang Bersama, atau saat ada rapor belajar baru.</p>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-5 space-y-3">
                @foreach($emails as $mail)
                    <button
                        type="button"
                        @click="selectMail({{ $mail->id }})"
                        :class="activeId === {{ $mail->id }} ? 'bg-nyakola-forest text-nyakola-cream shadow-lg border-nyakola-forest' : 'nyakola-surface hover:bg-nyakola-mint/50 text-nyakola-forest'"
                        class="w-full text-left rounded-2xl p-5 border transition space-y-2"
                    >
                        <div class="flex items-center justify-between gap-2 text-[11px] font-bold uppercase tracking-wider">
                            <span :class="activeId === {{ $mail->id }} ? 'text-nyakola-yellow' : 'text-nyakola-fresh'" class="flex items-center gap-1.5">
                                @if(in_array($mail->id, $unreadIds, true))<span class="w-2 h-2 rounded-full bg-nyakola-coral" aria-label="Baru"></span>@endif
                                {{ $catLabel($mail->category) }}
                            </span>
                            <span class="opacity-70">{{ $mail->sent_at->diffForHumans() }}</span>
                        </div>
                        <h3 class="font-display font-bold text-sm leading-snug">{{ $mail->subject }}</h3>
                        @if($isSystem)<p class="text-xs opacity-75">Kepada: {{ $mail->recipient_name }} ({{ $mail->recipient_email }})</p>@endif
                    </button>
                @endforeach

                @if($emails->hasPages())
                    <div class="pt-2">{{ $emails->links() }}</div>
                @endif
            </div>

            <div id="email-detail-panel" class="lg:col-span-7 scroll-mt-24">
                @foreach($emails as $mail)
                    <div x-show="activeId === {{ $mail->id }}" @if(!$loop->first) x-cloak @endif class="nyakola-surface rounded-[2rem] p-7 sm:p-9 space-y-6 hc-panel">
                        <div class="space-y-2 border-b border-nyakola-forest/10 pb-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">{{ $catLabel($mail->category) }}</span>
                                <span class="text-xs text-nyakola-forest/65 hc-muted">
                                    @if($isSystem){{ $mail->delivery_status === 'sent' ? 'Terkirim lewat SMTP' : 'Hanya tercatat (SMTP tidak aktif)' }} · @endif{{ $mail->sent_at->translatedFormat('j F Y, H.i') }}
                                </span>
                            </div>
                            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-nyakola-forest hc-ink">{{ $mail->subject }}</h2>
                            @if($isSystem)
                                <p class="text-xs text-nyakola-forest/70 hc-muted">Penerima: <strong>{{ $mail->recipient_name }}</strong> &lt;{{ $mail->recipient_email }}&gt;</p>
                            @endif
                        </div>

                        <div class="rounded-2xl overflow-hidden border border-nyakola-forest/10">
                            {!! $mail->body_html !!}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

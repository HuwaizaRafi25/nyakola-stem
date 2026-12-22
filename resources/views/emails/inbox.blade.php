@extends('layouts.app')

@section('content')
@php
    $backUrl = $user->isAdmin() ? route('admin.dashboard') : ($user->isMentor() ? route('mentor.dashboard') : route('dashboard'));
    $backLabel = $user->isAdmin() ? 'Kembali ke Panel Admin' : ($user->isMentor() ? 'Kembali ke Studio Mentor' : 'Kembali ke Dasbor Saya');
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
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← {{ $backLabel }}</span>
        </a>

        @if($user->isAdmin())
            <div class="flex items-center gap-2">
                <a href="{{ route('emails.index') }}" class="px-4 py-2 rounded-full text-xs font-bold transition {{ ($scope ?? 'pribadi') === 'pribadi' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest' }}">
                    Kotak Surat Saya
                </a>
                <a href="{{ route('emails.index', ['cakupan' => 'sistem']) }}" class="px-4 py-2 rounded-full text-xs font-bold transition {{ ($scope ?? 'pribadi') === 'sistem' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest' }}">
                    Log Email Sistem (Admin)
                </a>
            </div>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/75 border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="bara-reading" alt="Bara membaca laporan surat" class="w-full h-full" />
            </div>
            <div class="space-y-2">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">
                    {{ ($scope ?? 'pribadi') === 'sistem' ? 'Audit Log Email Sistem' : 'Kotak Surat Pribadi • ' . $user->email }}
                </span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    {{ ($scope ?? 'pribadi') === 'sistem' ? 'Log Email Sistem NYAKOLA' : 'Kotak Surat ' . $user->name }}
                </h1>
                <p class="text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    Seluruh laporan ketuntasan belajar, pengingat <em>spaced repetition</em>, notifikasi balasan mentor, dan status kurasi modul untuk akunmu tersimpan rapi di sini.
                </p>
            </div>
        </div>
        <span class="px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold shrink-0">
            {{ $emails->count() }} Surat Tercatat
        </span>
    </div>

    @if($emails->isEmpty())
        <div class="nyakola-surface rounded-[2rem] p-12 text-center space-y-3">
            <div class="w-20 h-20 mx-auto">
                <x-nyakola-art name="bara-curious" alt="Belum ada surat" class="w-full h-full" />
            </div>
            <p class="font-display font-bold text-lg text-nyakola-forest hc-ink">Belum Ada Surat Masuk untuk Akun Ini</p>
            <p class="text-sm text-nyakola-forest/70 hc-muted">Selesaikan cek pemahaman, misi simulasi, atau tunggu notifikasi kurasi untuk melihat rapor otomatis di sini.</p>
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
                            <span :class="activeId === {{ $mail->id }} ? 'text-nyakola-yellow' : 'text-nyakola-fresh'">
                                {{ str_replace('_', ' ', $mail->category) }}
                            </span>
                            <span class="opacity-70">{{ $mail->sent_at->diffForHumans() }}</span>
                        </div>
                        <h3 class="font-display font-bold text-sm leading-snug">{{ $mail->subject }}</h3>
                        <p class="text-xs opacity-75">Kepada: {{ $mail->recipient_name }} ({{ $mail->recipient_email }})</p>
                    </button>
                @endforeach
            </div>

            <div id="email-detail-panel" class="lg:col-span-7 scroll-mt-24">
                @foreach($emails as $mail)
                    <div x-show="activeId === {{ $mail->id }}" @if(!$loop->first) x-cloak @endif class="nyakola-surface rounded-[2rem] p-7 sm:p-9 space-y-6">
                        <div class="space-y-2 border-b border-nyakola-forest/10 pb-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold uppercase">
                                    {{ str_replace('_', ' ', $mail->category) }}
                                </span>
                                <span class="text-xs text-nyakola-forest/65 hc-muted">
                                    Status: {{ $mail->delivery_status === 'sent' ? 'Terkirim via SMTP' : 'Terekam di Pratinjau Sistem' }} • {{ $mail->sent_at->translatedFormat('d F Y, H:i') }} WIB
                                </span>
                            </div>
                            <h2 class="font-display font-extrabold text-xl sm:text-2xl text-nyakola-forest hc-ink">{{ $mail->subject }}</h2>
                            <p class="text-xs text-nyakola-forest/70 hc-muted">
                                Penerima: <strong>{{ $mail->recipient_name }}</strong> &lt;{{ $mail->recipient_email }}&gt;
                            </p>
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

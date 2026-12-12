@extends('layouts.app')

@section('content')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
@endphp
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-10" x-data="{ replyToId: null }">
    <div>
        <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke Peta {{ $module->code }}</span>
        </a>
    </div>

    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-cream border border-nyakola-forest/10 p-2 shrink-0">
                <x-nyakola-art name="aru-happy" alt="Aru si Cendrawasih" class="w-full h-full" />
            </div>
            <div class="space-y-1">
                <div class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted">
                    <a href="{{ route('learn.overview', $module->slug) }}" class="hover:text-nyakola-forest">Peta {{ $module->code }}</a>
                    <span>/</span>
                    <span class="text-nyakola-fresh font-bold">Ruang Karsa</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">Diskusi {{ $module->title }}</h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">Ing Madya Mangun Karsa — saling menguji gagasan dan temuan eksperimen bersama.</p>
            </div>
        </div>

        @if(!$isPreview)
            <a href="{{ route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']) }}" class="px-6 py-3 rounded-full nyakola-btn-primary text-xs shrink-0 text-center">
                Lanjut ke Evaluasi Akhir
            </a>
        @elseif($canManage)
            <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs shrink-0 text-center">
                Kelola Bab &amp; Soal
            </a>
        @endif
    </header>

    <section class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-nyakola-paper border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                    <x-nyakola-art name="aru-observing" alt="Aru merangkum diskusi" class="w-full h-full" />
                </div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Kilas Karsa • Ringkasan Diskusi AI</span>
                    <h2 class="font-display font-bold text-xl text-nyakola-forest mt-0.5 hc-ink">Intisari Pembahasan Tanpa Perlu Menggulir Panjang</h2>
                </div>
            </div>
            @auth
                <form action="{{ route('learn.discussion.summarize', $module->slug) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold hover:bg-nyakola-fresh transition">
                        Perbarui Ringkasan AI
                    </button>
                </form>
            @endauth
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 space-y-1.5 hc-panel">
                <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Intisari</span>
                <p class="text-xs sm:text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                    {{ $module->ai_discussion_summary_json['intisari'] ?? 'Belum ada ringkasan. Klik perbarui untuk menyarikan diskusi.' }}
                </p>
            </div>
            <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 space-y-1.5 hc-panel">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Perspektif Menonjol</span>
                    <x-nyakola-art name="aru-proud" alt="Apresiasi Aru" class="w-6 h-6" />
                </div>
                <p class="text-xs sm:text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                    {{ $module->ai_discussion_summary_json['perspektif_terbaik'] ?? 'Menunggu argumen kritis pelajar.' }}
                </p>
            </div>
            <div class="p-5 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 space-y-1.5 hc-panel">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Pertanyaan Pemicu</span>
                    <x-nyakola-art name="aru-curious" alt="Aru memantik pertanyaan" class="w-6 h-6" />
                </div>
                <p class="text-xs sm:text-sm text-nyakola-forest/85 leading-relaxed hc-ink">
                    {{ $module->ai_discussion_summary_json['pertanyaan_pemicu'] ?? 'Temuan apa yang paling mengejutkanmu dari simulasi tadi?' }}
                </p>
            </div>
        </div>
    </section>

    <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-4">
        <div class="flex items-center gap-3">
            <x-nyakola-art name="aru-thinking" alt="Aru menyimak pendapatmu" class="w-9 h-9 shrink-0" />
            <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Bagikan Pengamatan atau Pertanyaanmu</h3>
        </div>
        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        @auth
            <form action="{{ route('learn.discussion.post', $module->slug) }}" method="POST" class="space-y-4">
                @csrf
                <textarea
                    name="body"
                    rows="3"
                    required
                    minlength="6"
                    placeholder="Ceritakan hasil pengamatanmu dari studio simulasi atau tanyakan bagian konsep yang ingin didiskusikan (min. 6 karakter)..."
                    class="w-full p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                >{{ old('body') }}</textarea>
                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                        Kirim Tanggapan
                    </button>
                </div>
            </form>
        @else
            <p class="text-sm text-nyakola-forest/75 hc-muted">
                Silakan <a href="{{ route('login') }}" class="font-bold text-nyakola-fresh underline">masuk terlebih dahulu</a> untuk ikut menuliskan tanggapan di Ruang Karsa.
            </p>
        @endauth
    </section>

    <section class="space-y-5">
        <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Percakapan Pelajar & Mentor ({{ $discussions->count() }})</h3>

        @foreach($discussions as $disc)
            <article class="nyakola-surface rounded-3xl p-6 sm:p-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">{{ $disc->user->name ?? 'Pelajar' }}</span>
                        @if($disc->user && $disc->user->isMentor())
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold">Mentor</span>
                        @elseif($disc->user && $disc->user->isAdmin())
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold">Admin</span>
                        @endif
                        <span class="text-xs text-nyakola-forest/60 hc-muted">{{ $disc->user->institution ?? '' }} • {{ $disc->created_at->diffForHumans() }}</span>
                        @if($disc->is_mentor_verified)
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold">
                                Terverifikasi Ilmiah
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($canManage)
                            <form action="{{ route('mentor.discussions.verify', $disc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-bold transition {{ $disc->is_mentor_verified ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-mint text-nyakola-forest hover:bg-nyakola-yellow' }}">
                                    {{ $disc->is_mentor_verified ? 'Batal Verifikasi' : 'Verifikasi Ilmiah' }}
                                </button>
                            </form>
                        @endif
                        @if(auth()->check() && auth()->user()->isAdmin())
                            <form action="{{ route('admin.discussions.delete', $disc->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus Diskusi?', 'Komentar ini akan dihapus permanen.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-full bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-[11px] font-bold transition">Hapus</button>
                            </form>
                        @endif
                        @auth
                            <button type="button" @click="replyToId = (replyToId === {{ $disc->id }} ? null : {{ $disc->id }})" class="px-3 py-1 rounded-full text-xs font-semibold text-nyakola-forest/75 hover:bg-nyakola-mint transition hc-muted">
                                Balas
                            </button>
                            <form action="{{ route('learn.discussion.upvote', $disc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3.5 py-1 rounded-full bg-nyakola-cream border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-yellow transition hc-panel">
                                    Setuju ({{ $disc->upvotes }})
                                </button>
                            </form>
                        @else
                            <span class="px-3 py-1 rounded-full bg-nyakola-cream border border-nyakola-forest/10 text-xs font-semibold text-nyakola-forest/70">
                                {{ $disc->upvotes }} Setuju
                            </span>
                        @endauth
                    </div>
                </div>

                <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed hc-ink">{{ $disc->body }}</p>

                <div x-show="replyToId === {{ $disc->id }}" x-cloak class="pt-2">
                    <form action="{{ route('learn.discussion.post', $module->slug) }}" method="POST" class="flex flex-col sm:flex-row gap-2.5">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $disc->id }}">
                        <input type="text" name="body" required minlength="6" placeholder="Tulis balasanmu (min. 6 karakter)..." class="flex-1 px-4 py-2.5 rounded-xl bg-nyakola-cream/80 border border-nyakola-forest/15 text-xs text-nyakola-forest">
                        <button type="submit" class="px-5 py-2.5 rounded-xl nyakola-btn-secondary text-xs">Kirim Balasan</button>
                    </form>
                </div>

                @if($disc->replies->count() > 0)
                    <div class="pl-5 border-l-2 border-nyakola-fresh/25 space-y-3 pt-2">
                        @foreach($disc->replies as $rep)
                            <div class="p-4 rounded-2xl bg-nyakola-mint/45 space-y-1.5 hc-panel">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-xs text-nyakola-forest hc-ink">{{ $rep->user->name ?? 'Anggota' }}</span>
                                    @if($rep->user && $rep->user->isMentor())
                                        <span class="px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold">Mentor</span>
                                    @elseif($rep->user && $rep->user->isAdmin())
                                        <span class="px-2 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold">Admin</span>
                                    @endif
                                    <span class="text-[11px] text-nyakola-forest/60 hc-muted">{{ $rep->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs sm:text-sm text-nyakola-forest/85 leading-relaxed hc-ink">{{ $rep->body }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @endforeach
    </section>
</div>
@endsection

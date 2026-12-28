@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-5 sm:px-8 py-14 lg:py-20">
    <section class="nyakola-surface rounded-[2rem] p-7 sm:p-10 text-center space-y-5 hc-panel">
        <x-nyakola-art name="aru-happy" alt="" class="w-24 h-24 mx-auto" />
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">Pengajuanmu sedang ditinjau admin</h1>
        <p class="text-base text-nyakola-forest/80 leading-relaxed hc-muted">Kami akan menghubungimu di <strong class="text-nyakola-forest break-words hc-ink">{{ $email }}</strong>. Setelah disetujui, kamu menerima tautan untuk membuat kata sandi dan langsung masuk ke Ruang mentor.</p>
        <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted">Belum ada akun yang dibuat, jadi kamu tidak perlu mendaftar lagi. Sambil menunggu, kamu bisa melihat modul yang sudah terbit.</p>
        <a href="{{ route('modules.index') }}" class="inline-flex items-center min-h-11 px-7 py-3 rounded-full nyakola-btn-primary text-sm">Lihat katalog modul →</a>
    </section>
</div>
@endsection

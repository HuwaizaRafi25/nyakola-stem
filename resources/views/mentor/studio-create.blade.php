@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $slotData = $slots->map(fn ($s) => ['code' => $s->code, 'title' => $s->title, 'grade' => $s->grade, 'strand' => $s->strand, 'votes' => $s->roadmap_votes])->values();
    $pre = $slots->firstWhere('code', strtoupper($preselect));
@endphp
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-10 lg:py-14 space-y-10"
     x-data="{ slots: @js($slotData), code: @js(old('code', $pre?->code ?? '')), title: @js(old('title', $pre?->title ?? '')), custom: {{ old('code') && ! $pre ? 'true' : 'false' }},
               pick(s) { this.code = s.code; this.title = s.title; this.custom = false; } }">
    <a href="{{ route('mentor.dashboard') }}" class="text-xs font-bold text-nyakola-forest/60 hover:text-nyakola-forest">← Ruang mentor</a>

    <header class="space-y-3 max-w-3xl">
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Susun modul baru</h1>
        <p class="text-nyakola-forest/75 leading-relaxed hc-muted">Setiap modul NYAKOLA melewati lima langkah yang sama. Kamu bisa berhenti kapan saja; semua tersimpan sebagai draf sampai kamu mengajukannya.</p>
    </header>

    <ol class="grid sm:grid-cols-5 gap-3 text-sm">
        @foreach([
            ['Identitas', 'Kode kurikulum, judul, pertanyaan pembuka, tujuan belajar.'],
            ['Paket interaktif', 'Satu berkas HTML hasil produksi dengan kit di bawah.'],
            ['Bank soal', 'Minimal 20 soal terverifikasi, target 100 dengan HOTS dan uraian.'],
            ['Pratinjau', 'Coba sebagai siswa, sampai misi dan evaluasi.'],
            ['Ajukan kurasi', 'Admin memeriksa dengan daftar periksa yang sama.'],
        ] as $i => [$t, $d])
            <li class="rounded-2xl bg-white border border-nyakola-forest/10 p-4 hc-panel">
                <span class="w-7 h-7 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                <span class="block font-bold text-nyakola-forest mt-2 hc-ink">{{ $t }}</span>
                <span class="block text-xs text-nyakola-forest/65 mt-1 hc-muted">{{ $d }}</span>
            </li>
        @endforeach
    </ol>

    <section class="rounded-[2rem] nyakola-surface-mint p-6 sm:p-7 space-y-3" aria-labelledby="kit-title">
        <h2 id="kit-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kit produksi paket</h2>
        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">Paket disusun dengan bantuan AI: buka chat baru, lampirkan modul acuan Hukum Newton, tempel seluruh master prompt, lalu ganti bagian PENUGASAN dengan kode, judul, tiga topik, dan kasus modulmu. Uji hasilnya di Chrome sampai misi gagal dan berhasil, lalu unggah di langkah 2.</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('mentor.studio.kit', 'master-prompt') }}" class="px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Master prompt v9.3</a>
            <a href="{{ route('mentor.studio.kit', 'referensi-hukum-newton') }}" class="px-4 py-2 rounded-full bg-white text-nyakola-forest text-xs font-bold border border-nyakola-forest/15">Modul acuan: Hukum Newton</a>
            <a href="{{ route('mentor.studio.kit', 'contoh-brief') }}" class="px-4 py-2 rounded-full bg-white text-nyakola-forest text-xs font-bold border border-nyakola-forest/15">Contoh brief (Teknologi 10)</a>
        </div>
    </section>

    <form method="POST" action="{{ route('mentor.studio.store') }}" class="space-y-6">
        @csrf
        <section class="space-y-4" aria-labelledby="slot-title">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <h2 id="slot-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">1. Pilih slot di peta kurikulum</h2>
                    <p class="text-sm text-nyakola-forest/65 hc-muted">Slot yang belum dipegang mentor lain. Angka "diminta" adalah jumlah siswa yang meminta modul itu.</p>
                </div>
                <button type="button" @click="custom = true; code = ''; title = ''" class="text-xs font-bold text-nyakola-fresh underline underline-offset-4">Kode di luar peta</button>
            </div>

            @error('code')<p class="p-3 rounded-xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm font-semibold">{{ $message }}</p>@enderror

            <div x-show="!custom" class="max-h-[26rem] overflow-y-auto rounded-2xl border border-nyakola-forest/10 bg-white divide-y divide-nyakola-forest/5">
                @forelse($slots->groupBy('grade') as $g => $group)
                    <div class="px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-nyakola-forest/50 bg-nyakola-cream/60 sticky top-0">Kelas {{ $g }}</div>
                    @foreach($group as $s)
                        <button type="button" @click="pick(@js(['code' => $s->code, 'title' => $s->title]))"
                            class="w-full text-left px-4 py-3 flex items-center justify-between gap-3 hover:bg-nyakola-mint/50 transition"
                            :class="code === '{{ $s->code }}' ? 'bg-nyakola-mint' : ''">
                            <span><span class="text-xs font-bold text-nyakola-fresh">{{ $s->code }} · {{ Curriculum::strandLabel($s->strand) }}</span>
                                <span class="block font-semibold text-nyakola-forest">{{ $s->title }}</span></span>
                            @if($s->roadmap_votes)<span class="text-[11px] font-bold text-nyakola-forest/60 shrink-0">{{ $s->roadmap_votes }} diminta</span>@endif
                        </button>
                    @endforeach
                @empty
                    <p class="p-6 text-sm text-nyakola-forest/60">Semua slot sudah dipegang mentor. Gunakan kode di luar peta.</p>
                @endforelse
            </div>
        </section>

        <section class="grid sm:grid-cols-3 gap-4 items-end">
            <label class="space-y-1.5">
                <span class="text-sm font-bold text-nyakola-forest">Kode</span>
                <input name="code" x-model="code" :readonly="!custom" required placeholder="mis. S10-05" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15 bg-white font-semibold uppercase" :class="!custom ? 'bg-nyakola-cream/60' : ''">
            </label>
            <label class="space-y-1.5 sm:col-span-2">
                <span class="text-sm font-bold text-nyakola-forest">Judul modul</span>
                <input name="title" x-model="title" required maxlength="160" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15 bg-white font-semibold">
            </label>
        </section>
        <p class="text-xs text-nyakola-forest/60" x-show="custom" x-cloak>Pola kode: huruf rumpun (S, T, E, M) + kelas (10–12) + nomor urut dua digit.</p>

        <div class="flex justify-end">
            <button type="submit" :disabled="!code || !title" class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40">Buat draf dan lanjut ke Studio</button>
        </div>
    </form>
</div>
@endsection

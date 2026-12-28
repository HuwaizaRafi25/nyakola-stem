@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    // Mode kembali seperti saat dikirim, supaya daftar slot tidak hilang ketika kirimannya ditolak.
    // Bila semua slot peta sudah terisi, yang tersisa hanya modul di luar peta.
    $mapFull = $slots->isEmpty();
    $mode = $mapFull || old('mode') === 'luar' ? 'luar' : 'peta';
    $selected = strtoupper(trim((string) old('code', $preselect)));
@endphp
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-10 lg:py-14 space-y-10">
    <header class="space-y-3 max-w-3xl">
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Susun modul baru</h1>
        <p class="text-nyakola-forest/75 leading-relaxed hc-muted">Setiap modul NYAKOLA melewati lima langkah yang sama. Kamu bisa berhenti kapan saja; semua tersimpan sebagai draf sampai kamu mengajukannya.</p>
    </header>

    <ol class="grid sm:grid-cols-5 gap-3 text-sm">
        @foreach([
            ['Identitas', 'Kode kurikulum, judul, pertanyaan pembuka, tujuan belajar.'],
            ['Paket interaktif', 'Materi, studio 3D, dan soal dalam satu berkas yang disusun bersama chat AI.'],
            ['Bank soal', 'Minimal 20 soal terverifikasi, target 100 dengan soal penalaran (HOTS) dan uraian.'],
            ['Pratinjau', 'Coba sebagai siswa, sampai misi dan evaluasi.'],
            ['Ajukan ke admin', 'Admin memeriksa dengan daftar periksa yang sama.'],
        ] as $i => [$t, $d])
            <li class="rounded-2xl bg-white border border-nyakola-forest/10 p-4 hc-panel">
                <span class="w-7 h-7 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                <span class="block font-bold text-nyakola-forest mt-2 hc-ink">{{ $t }}</span>
                <span class="block text-xs text-nyakola-forest/65 mt-1 hc-muted">{{ $d }}</span>
            </li>
        @endforeach
    </ol>

    <p class="rounded-2xl nyakola-surface-mint px-5 py-4 text-sm text-nyakola-forest leading-relaxed hc-panel hc-ink">Mulai dari identitas modulnya dulu. Di Langkah 2 sudah ada prompt yang terisi otomatis untuk menyusun paket interaktif bersama chat AI, jadi kamu tidak perlu bisa coding.</p>

    <form method="POST" action="{{ route('mentor.studio.store') }}" class="space-y-6" x-data="slotPicker()" @pageshow.window="sync()">
        @csrf
        <input type="hidden" name="mode" value="{{ $mode }}" :value="mode">
        <section class="space-y-4" aria-labelledby="slot-title">
            <div class="space-y-1">
                <h2 id="slot-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">1. Pilih slot di peta kurikulum</h2>
                <p class="text-sm text-nyakola-forest/65 hc-muted">Slot yang belum dipegang mentor lain. Angka "diminta" adalah jumlah siswa yang meminta modul itu.</p>
            </div>
            @if($mapFull)
                <p class="rounded-2xl bg-nyakola-cream px-5 py-4 text-sm font-semibold text-nyakola-forest leading-relaxed hc-panel hc-ink" role="status">Semua slot kurikulum inti sudah terisi. Kamu tetap bisa menyusun modul pengayaan lewat Modul di luar peta.</p>
            @endif

            <div class="inline-flex flex-wrap gap-1 p-1 rounded-full bg-nyakola-forest/5" role="group" aria-label="Cara memilih kode">
                @foreach(['peta' => 'Pilih dari peta', 'luar' => 'Modul di luar peta'] as $modeKey => $modeLabel)
                    <button type="button" @click="mode = '{{ $modeKey }}'" :aria-pressed="mode === '{{ $modeKey }}' ? 'true' : 'false'"
                        class="min-h-11 px-5 rounded-full text-sm font-bold transition" :class="mode === '{{ $modeKey }}' ? 'bg-nyakola-forest text-nyakola-cream' : 'text-nyakola-forest'">{{ $modeLabel }}</button>
                @endforeach
            </div>

            @if($errors->any())
                <div class="p-3 rounded-xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm font-semibold" role="alert">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</div>
            @endif

            {{-- Slot memakai radio asli: pilihannya tetap jalan dan terkirim walau skrip halaman belum termuat. --}}
            <div x-show="mode === 'peta'" @if($mode === 'luar') x-cloak @endif x-ref="list" class="relative max-h-[26rem] overflow-y-auto rounded-2xl border border-nyakola-forest/15 bg-white" role="radiogroup" aria-labelledby="slot-title">
                @foreach(Curriculum::GRADES as $g => $gradeMeta)
                    @php $gradeSlots = $slots->where('grade', $g); @endphp
                    <div class="sticky top-0 z-10 px-4 py-2 text-xs font-bold text-nyakola-forest bg-nyakola-cream border-y border-nyakola-forest/10">Kelas {{ $g }} <span class="font-normal text-nyakola-forest/65">· {{ $gradeSlots->count() ? $gradeSlots->count().' slot tersedia' : 'semua slot sudah diambil' }}</span></div>
                    @foreach($gradeSlots as $s)
                        <label class="relative flex items-center gap-3 min-h-11 px-4 py-3 cursor-pointer border-b border-nyakola-forest/5 hover:bg-nyakola-cream/50 has-[:checked]:bg-nyakola-forest has-[:checked]:text-nyakola-cream text-nyakola-forest has-[:focus-visible]:outline-2 has-[:focus-visible]:-outline-offset-2 has-[:focus-visible]:outline-nyakola-fresh">
                            <input type="radio" name="code" value="{{ $s->code }}" data-title="{{ $s->title }}" required @checked($mode === 'peta' && $selected === $s->code) :disabled="mode !== 'peta'" @change="sync()" class="w-5 h-5 shrink-0 accent-[#398B60]">
                            <span class="min-w-0 flex-1"><span class="block text-xs font-bold">{{ $s->code }} · {{ Curriculum::strandLabel($s->strand) }}</span>
                                <span class="block font-semibold">{{ $s->title }}</span></span>
                            @if($s->roadmap_votes)<span class="text-xs font-bold shrink-0">{{ $s->roadmap_votes }} diminta</span>@endif
                        </label>
                    @endforeach
                @endforeach
            </div>

            <div x-show="mode === 'luar'" @if($mode !== 'luar') style="display:none" @endif class="space-y-3 rounded-2xl border border-nyakola-forest/15 bg-white p-5 hc-panel">
                <p class="text-sm text-nyakola-forest/75 hc-muted">Peta kurikulum menjaga urutan belajar siswa supaya modul tidak tumpang tindih. Pakai pilihan ini bila topikmu memang belum ada di peta, misalnya modul pengayaan.</p>
                <div class="grid sm:grid-cols-3 gap-4">
                    <label class="space-y-1.5"><span class="text-sm font-bold text-nyakola-forest hc-ink">Kelas <x-field-mark /></span>
                        <select name="grade" x-model="customGrade" @disabled($mode !== 'luar') :disabled="mode !== 'luar'" required class="nyakola-input">
                            <option value="">Pilih kelas</option>
                            @foreach(array_keys(Curriculum::GRADES) as $g)<option value="{{ $g }}" @selected((string) old('grade') === (string) $g)>{{ $g }}</option>@endforeach
                        </select></label>
                    <label class="space-y-1.5"><span class="text-sm font-bold text-nyakola-forest hc-ink">Rumpun <x-field-mark /></span>
                        <select name="strand" x-model="customStrand" @disabled($mode !== 'luar') :disabled="mode !== 'luar'" required class="nyakola-input">
                            <option value="">Pilih rumpun</option>
                            @foreach(Curriculum::STRANDS as $strandKey => $strandMeta)<option value="{{ $strandKey }}" @selected(old('strand') === $strandKey)>{{ $strandMeta['label'] }}</option>@endforeach
                        </select></label>
                    <label class="space-y-1.5"><span class="text-sm font-bold text-nyakola-forest hc-ink">Judul modul <x-field-mark /></span>
                        <input name="title" x-model="customTitle" value="{{ old('title') }}" @disabled($mode !== 'luar') :disabled="mode !== 'luar'" required minlength="3" maxlength="160" class="nyakola-input"></label>
                </div>
                <p class="text-sm font-semibold text-nyakola-forest hc-ink" aria-live="polite" x-text="customCode ? 'Kode otomatis: ' + customCode : (customGrade && customStrand ? 'Nomor urut untuk pilihan ini sudah habis. Pilih kelas atau rumpun lain.' : 'Kode otomatis muncul setelah kamu memilih kelas dan rumpun.')">Kode otomatis ditetapkan dari kelas dan rumpun yang kamu pilih.</p>
            </div>
        </section>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl nyakola-surface-mint p-5 hc-panel">
            <div class="min-w-0" aria-live="polite">
                <p class="text-xs font-bold text-nyakola-fresh hc-muted">Modul yang akan disusun</p>
                <p id="slot-terpilih" class="font-display font-bold text-lg text-nyakola-forest break-words hc-ink" x-text="ready ? code + ' · ' + title : (mode === 'peta' ? 'Belum ada slot yang dipilih' : 'Pilih kelas dan rumpun, lalu isi judulnya')">Pilih satu slot di atas</p>
                <p class="text-xs text-nyakola-forest/65 hc-muted">Judul masih bisa diubah di Langkah 1.</p>
            </div>
            <button type="submit" :disabled="!ready" class="shrink-0 min-h-11 px-8 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40 disabled:cursor-not-allowed">Buat draf dan lanjut ke Studio</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function slotPicker() {
        return {
            mode: @js($mode),
            slot: null,
            // Pratinjau saja. Kode akhirnya dihitung ulang di server saat draf dibuat.
            nextCodes: @js($nextCodes),
            customGrade: @js((string) old('grade')),
            customStrand: @js((string) old('strand')),
            customTitle: @js($mode === 'luar' ? (string) old('title') : ''),
            get customCode() { return this.nextCodes[this.customStrand]?.[this.customGrade] ?? ''; },
            get code() { return this.mode === 'peta' ? (this.slot ? this.slot.code : '') : this.customCode; },
            get title() { return this.mode === 'peta' ? (this.slot ? this.slot.title : '') : this.customTitle.trim(); },
            get ready() { return this.code !== '' && this.title !== ''; },
            init() {
                this.sync();
                const picked = this.$refs.list.querySelector('input:checked');
                if (picked) this.$refs.list.scrollTop = picked.parentElement.offsetTop - 60;
            },
            // Dibaca dari radio yang tercentang, jadi pilihan sebelum skrip siap atau setelah tombol kembali ikut terbaca.
            sync() {
                const picked = this.$refs.list.querySelector('input:checked');
                this.slot = picked ? { code: picked.value, title: picked.dataset.title } : null;
            },
        };
    }
</script>
@endpush

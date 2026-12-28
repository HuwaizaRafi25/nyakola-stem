@extends('layouts.app')

@section('content')
@php
    $roman = ['I', 'II', 'III', 'IV', 'V'];
    $topics = $module->topicTitles();
    $goals = array_pad((array) ($module->learning_goals_json ?? []), 3, '');
    $bank = $check['bank'];
    $byKey = collect($check['checks'])->keyBy('key');
    $hasPackage = $byKey['package']['ok'] ?? false;
    $statusLabel = $module->isArchived() ? 'Arsip' : $module->statusLabel();
    $statusLabel = $module->isRevision() ? 'Revisi · '.mb_strtolower($statusLabel) : $statusLabel;
    $isAdmin = auth()->user()->isAdmin();
    $canEdit = $editBlock === null;
    // Catatan admin terakhir tampil selama kiriman yang dikembalikan belum diajukan lagi.
    $lastEvent = collect($module->internal('riwayat'))->last();
    $adminNote = $module->status === 'draft' && in_array($lastEvent['jenis'] ?? '', ['dikembalikan', 'revisi_ditolak'], true) ? ($lastEvent['catatan'] ?? null) : null;
    $stepDone = [
        1 => $byKey['identity']['ok'] ?? false,
        2 => $hasPackage && ($byKey['topics']['ok'] ?? false),
        3 => collect($check['checks'])->whereIn('key', ['bank_min', 'topic_cover', 'bank_target', 'hots', 'essay', 'variety'])->every(fn ($c) => $c['ok'] || ! $c['required']),
    ];

    // Isi formulir soal: kiriman terakhir yang gagal, atau draf yang sedang diubah, atau kosong.
    $answer = $editing->answer_json ?? [];
    $rightKeys = $answer['keys'] ?? array_filter([$answer['key'] ?? null]);
    $form = [
        'type' => old('type', $editing->type ?? 'mcq'),
        'topic' => (string) old('topic', $editing->topic_index ?? ''),
        'level' => old('level', $editing->cognitive_level ?? 'C4'),
        'difficulty' => (string) old('difficulty', $editing->difficulty ?? 2),
        'stem' => old('stem', $editing->stem ?? ''),
        'options' => old('options', array_column($editing->options_json ?? [], 'text')),
        'whys' => old('whys', array_column($editing->options_json ?? [], 'why')),
        'correct' => old('correct', $rightKeys),
        'accepted' => old('accepted', implode('; ', $answer['accepted'] ?? [])),
        'numeric' => old('numeric', $answer['numeric'] ?? ''),
        'tolerance' => old('tolerance', $answer['tolerance'] ?? 0.02),
        'model_answer' => old('model_answer', $answer['model_answer'] ?? ''),
        'rubric' => old('rubric', implode("\n", $answer['rubric'] ?? [])),
        'explanation' => old('explanation', $editing->explanation ?? ''),
        'concept' => old('concept', $editing->concept_tag ?? ''),
    ];
    // Topik selalu tiga di semua modul, juga sebelum paketnya diunggah.
    $topicOptions = array_slice($roman, 0, \App\Services\PackageInspector::TOPIC_COUNT);
    $hotsHint = 'HOTS (C4–C6) berarti soal penalaran: siswa menganalisis kasus atau data, bukan sekadar hafalan.';
    $bankTotal = $bank['verified'] + $bank['unreviewed'];
    $identityErrors = $errors->hasAny(['title', 'subtitle', 'mystery_hook', 'summary', 'goals', 'goals.*', 'estimated_minutes', 'illustration']);
    $openPanel = $editing || $errors->has('stem') || old('type') ? 'manual' : ($errors->draft->any() || ($aiReport && ! $aiReport['ok']) ? 'ai' : '');
@endphp
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-12 space-y-8" x-data="{ dirty: @js($identityErrors), identityOpen: @js($canEdit && ($identityErrors || ! $stepDone[1])) }">
    <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ $module->curriculumCode() }} · {{ $module->placementLabel() }}
                <span class="ml-2 normal-case tracking-normal px-2.5 py-0.5 rounded-full {{ $module->status === 'published' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-yellow/40 text-nyakola-forest' }}">{{ $statusLabel }}</span>
                @if($module->status === 'draft' && $canEdit)<span class="ml-1 normal-case tracking-normal font-semibold text-nyakola-forest/70 hc-muted" role="status" x-text="dirty ? 'Ada perubahan belum disimpan' : '✓ Draf tersimpan'">✓ Draf tersimpan</span>@endif</p>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">{{ $module->title }}</h1>
            <p class="text-sm text-nyakola-forest/60">Disusun oleh {{ $module->authorName() ?? 'Tim Kurikulum' }}</p>
        </div>
        @if($hasPackage)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('learn.overview', $module->slug) }}" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-full bg-white border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest">Halaman modul ↗</a>
                <a href="{{ route('learn.overview', $module->slug) }}" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-full nyakola-btn-secondary text-xs">Pratinjau sebagai siswa ↗</a>
            </div>
        @endif
    </header>

    @php $revisionBanner = $module->needsRevision() ? $module->revision_note : $adminNote; @endphp
    @if($revisionBanner)
        <section class="rounded-[2rem] bg-[#FCE6E2] border-2 border-nyakola-coral/50 p-6 space-y-2 hc-panel" aria-labelledby="revisi-title" data-banner="revisi" role="status">
            <h2 id="revisi-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Catatan revisi dari admin</h2>
            <p class="text-base text-nyakola-forest leading-relaxed whitespace-pre-line hc-ink">{{ $revisionBanner }}</p>
            <p class="text-xs text-nyakola-forest/75 hc-muted">Perbaiki bagian ini dulu, lalu ajukan lagi dari Daftar periksa.</p>
        </section>
    @endif
    @if($changes !== null)
        <section class="rounded-[2rem] bg-nyakola-mint/50 border border-nyakola-fresh/20 p-6 space-y-3 hc-panel" aria-labelledby="beda-revisi-title">
            <h2 id="beda-revisi-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Beda dengan versi terbit</h2>
            <p class="text-sm text-nyakola-forest/75 hc-muted">Siswa tetap memakai versi terbit sampai admin menyetujui revisi ini. Progres mereka tidak berubah.</p>
            @include('mentor.partials.revision-changes')
        </section>
    @endif
    @if(! $canEdit)
        <p class="rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 p-4 text-sm font-semibold text-nyakola-forest hc-panel hc-ink">{{ $editBlock }}</p>
    @endif

    <div class="grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-8 space-y-8">

            {{-- Langkah 1 --}}
            <section id="langkah-1" class="scroll-mt-24 rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 sm:p-8 space-y-5 hc-panel">
                <button type="button" @click="identityOpen = !identityOpen" :aria-expanded="identityOpen" @disabled(! $canEdit) class="w-full flex items-center justify-between gap-3 text-left">
                    <span class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold {{ $stepDone[1] ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-forest text-nyakola-yellow' }}">{{ $stepDone[1] ? '✓' : '1' }}</span>
                        <span class="font-display font-bold text-xl text-nyakola-forest hc-ink">Identitas modul</span>
                    </span>
                    @if($canEdit)<span class="text-xs font-bold text-nyakola-fresh" x-text="identityOpen ? 'Tutup' : 'Ubah'"></span>@endif
                </button>
                @if($canEdit)
                <form id="form-identitas" x-show="identityOpen" x-cloak method="POST" action="{{ route('mentor.studio.identity', $module) }}" class="space-y-4" @input="dirty = true" @change="dirty = true">
                    @csrf
                    <p class="rounded-2xl bg-nyakola-cream/70 px-4 py-3 text-xs text-nyakola-forest/80 leading-relaxed hc-panel hc-ink">Setiap modul NYAKOLA berisi tepat <strong>3 topik</strong> (Topik I, II, dan III), jadi pilih cakupan yang pas untuk tiga topik. Kolom bertanda <x-field-mark /> perlu terisi sebelum modul diajukan, tapi draf boleh disimpan kapan saja.</p>
                    @if($identityErrors)
                        <div class="p-3 rounded-xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm font-semibold" role="alert">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</div>
                    @endif
                    <label class="block space-y-1.5"><span class="text-sm font-bold">Judul <x-field-mark /></span>
                        <input name="title" value="{{ old('title', $module->title) }}" required maxlength="160" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15"></label>
                    <label class="block space-y-1.5"><span class="text-sm font-bold">Subjudul <x-field-mark /></span> <span class="text-xs text-nyakola-forest/60">Satu kalimat: apa inti modul ini.</span>
                        <input name="subtitle" value="{{ old('subtitle', $module->subtitle) }}" maxlength="220" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15"></label>
                    <label class="block space-y-1.5"><span class="text-sm font-bold">Pertanyaan pembuka <x-field-mark /></span> <span class="text-xs text-nyakola-forest/60">Fenomena sehari-hari yang membuat siswa penasaran dan terjawab di akhir modul.</span>
                        <textarea name="mystery_hook" rows="2" maxlength="400" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15">{{ old('mystery_hook', $module->mystery_hook) }}</textarea></label>
                    <label class="block space-y-1.5"><span class="text-sm font-bold">Ringkasan <x-field-mark /></span>
                        <textarea name="summary" rows="3" maxlength="1200" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15">{{ old('summary', $module->summary) }}</textarea></label>
                    <fieldset class="space-y-2"><legend class="text-sm font-bold">Setelah modul ini, siswa bisa…</legend>
                        <p class="text-xs text-nyakola-forest/60">Tulis sebagai kemampuan yang bisa diamati (menghitung, membedakan, memprediksi), bukan "memahami".</p>
                        @foreach($goals as $i => $g)
                            <label class="block space-y-1"><span class="text-xs font-bold">Tujuan {{ $i + 1 }} <x-field-mark :optional="$i > 1" /></span>
                                <input name="goals[]" value="{{ old('goals.'.$i, $g) }}" maxlength="220" class="w-full px-4 py-2.5 rounded-2xl border border-nyakola-forest/15"></label>
                        @endforeach
                    </fieldset>
                    <fieldset class="space-y-3"><legend class="text-sm font-bold">Ilustrasi kartu modul <x-field-mark optional note="otomatis dari judul" /></legend>
                        <p class="text-xs text-nyakola-forest/70 hc-muted">Tampil di katalog dan dasbor siswa. Pilih adegan khusus hanya bila bendanya memang ada di modulmu. Kalau tidak ada yang pas, pakai ilustrasi umum rumpunnya. Hubungi admin bila perlu ilustrasi khusus.</p>
                        @php
                            $currentArt = old('illustration', $module->illustration);
                            $artCard = 'relative flex flex-col gap-2 h-full cursor-pointer rounded-2xl border-2 p-2 pb-3 text-xs leading-snug font-bold text-center has-[:checked]:border-nyakola-fresh has-[:checked]:bg-nyakola-mint/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-nyakola-fresh border-nyakola-forest/10';
                            // Gambar dipaskan ke bingkai 8:5 supaya keterangan di bawahnya selalu utuh.
                            $artFrame = 'relative block w-full aspect-[8/5] shrink-0 rounded-xl overflow-hidden';
                            $specific = array_diff_key(\App\Support\ModuleArt::SCENES, \App\Support\ModuleArt::GENERIC);
                        @endphp
                        <p class="text-xs font-bold text-nyakola-fresh hc-muted">Otomatis atau umum per rumpun</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                            <label class="{{ $artCard }}">
                                <input type="radio" name="illustration" value="" class="sr-only" @checked(blank($currentArt))>
                                <span class="{{ $artFrame }}"><x-module-art :module="$module->replicate()->fill(['illustration' => null])" class="absolute inset-0" /></span>
                                <span class="block">Otomatis dari judul</span>
                            </label>
                            @foreach(\App\Support\ModuleArt::GENERIC as $sceneKey => $sceneLabel)
                                <label class="{{ $artCard }}">
                                    <input type="radio" name="illustration" value="{{ $sceneKey }}" class="sr-only" @checked($currentArt === $sceneKey)>
                                    <span class="{{ $artFrame }}"><x-module-art :scene="$sceneKey" class="absolute inset-0" /></span>
                                    <span class="block">{{ $sceneLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="pt-2 text-xs font-bold text-nyakola-fresh hc-muted">Khusus topik</p>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                            @foreach($specific as $sceneKey => $sceneLabel)
                                <label class="{{ $artCard }}">
                                    <input type="radio" name="illustration" value="{{ $sceneKey }}" class="sr-only" @checked($currentArt === $sceneKey)>
                                    <span class="{{ $artFrame }}"><x-module-art :scene="$sceneKey" class="absolute inset-0" /></span>
                                    <span class="block">{{ $sceneLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <label class="block space-y-1.5 max-w-xs"><span class="text-sm font-bold">Perkiraan durasi (menit) <x-field-mark optional note="bawaan 90 menit" /></span>
                        <input type="number" name="estimated_minutes" min="20" max="600" value="{{ old('estimated_minutes', $module->estimated_minutes ?: 90) }}" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15"></label>
                    <div class="flex flex-wrap items-center gap-3">
                        <button class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Simpan identitas</button>
                        <span x-show="dirty" x-cloak class="text-xs font-semibold text-nyakola-forest/75 hc-muted">Ada perubahan belum disimpan</span>
                    </div>
                </form>
                @endif
            </section>

            {{-- Langkah 2 --}}
            <section id="langkah-2" class="scroll-mt-24 rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 sm:p-8 space-y-5 hc-panel">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold {{ $stepDone[2] ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-forest text-nyakola-yellow' }}">{{ $stepDone[2] ? '✓' : '2' }}</span>
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Paket interaktif</h2>
                </div>
                <p class="text-sm text-nyakola-forest/70 leading-relaxed">Satu berkas berisi materi, studio 3D, misi, dan soal. Kemajuan siswa tersimpan otomatis, dan berkas modulmu tidak bisa membuka data akun mereka.</p>

                @include('mentor.partials.package-kit', ['promptReady' => $stepDone[1]])

                @if($hasPackage)
                    <div class="rounded-2xl bg-nyakola-mint/50 p-4 space-y-2 text-sm">
                        <p class="font-bold text-nyakola-forest">Paket aktif · {{ count($topics) }} topik</p>
                        <ol class="space-y-1">
                            @foreach($topics as $k => $t)<li><span class="font-bold text-nyakola-fresh">{{ $roman[$k] ?? $k + 1 }}</span> {{ $t }}</li>@endforeach
                        </ol>
                    </div>
                @endif

                @if($uploadReport)
                    <div class="rounded-2xl p-4 space-y-2 text-sm {{ $uploadReport['ok'] ? 'bg-nyakola-mint/40 border border-nyakola-fresh/30' : 'bg-[#FCE6E2] border border-nyakola-coral/40' }}" role="status">
                        <p class="font-bold">{{ $uploadReport['ok'] ? 'Pemeriksaan paket: lolos' : 'Pemeriksaan paket: belum lolos' }}
                            @if(! empty($uploadReport['counts']))<span class="font-normal text-nyakola-forest/70">· Cek awal {{ $uploadReport['counts']['diagnostik'] ?? 0 }}, latihan {{ $uploadReport['counts']['latihan'] ?? 0 }}, Evaluasi {{ $uploadReport['counts']['evaluasi'] ?? 0 }}</span>@endif</p>
                        @foreach($uploadReport['errors'] as $e)<p class="text-nyakola-forest">✕ {{ $e }}</p>@endforeach
                        @foreach($uploadReport['warnings'] as $w)<p class="text-nyakola-forest/80">• {{ $w }}</p>@endforeach
                    </div>
                @elseif($check['report'] && ! empty($check['report']['warnings']))
                    <details class="text-sm text-nyakola-forest/75"><summary class="cursor-pointer font-bold">{{ count($check['report']['warnings']) }} catatan dari pemeriksaan paket</summary>
                        <ul class="mt-2 space-y-1">@foreach($check['report']['warnings'] as $w)<li>• {{ $w }}</li>@endforeach</ul></details>
                @endif

                @if($canEdit)
                <form method="POST" action="{{ route('mentor.studio.package', $module) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
                    @csrf
                    <x-file-input name="package" accept=".html,.htm" required />
                    <button class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm shrink-0">{{ $hasPackage ? 'Unggah versi baru' : 'Unggah dan periksa' }}</button>
                </form>
                <p class="text-xs text-nyakola-forest/65 hc-muted">Berkas .html <x-field-mark /> Isinya harus tepat 3 topik.</p>
                @endif
                @error('package')<p class="text-sm text-nyakola-forest font-semibold">{{ $message }}</p>@enderror
                @if($canEdit)<p class="text-xs text-nyakola-forest/55">Mengunggah ulang memperbarui soal dari paket. Soal yang kamu tambahkan di langkah 3 tetap tersimpan.</p>@endif

                @if($hasPackage)
                    <div id="materi-pendalaman" class="scroll-mt-24 border-t border-nyakola-forest/10 pt-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Materi pendalaman <x-field-mark optional /></h3>
                            <span class="text-xs font-bold px-3 py-1 rounded-full {{ $extraStatus['complete'] ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-forest/5 text-nyakola-forest/70' }}">
                                {{ $extraStatus['complete'] ? '✓ Lengkap untuk '.count($extraStatus['topics']).' topik' : ($extraStatus['exists'] ? 'Belum memenuhi standar' : 'Belum ada') }}
                            </span>
                        </div>
                        <p class="text-sm text-nyakola-forest/70 leading-relaxed">Tampil di halaman materi tiap topik sebagai <em>Baca lebih dalam</em>, <em>Contoh soal lain</em>, dan <em>Di sekitar kita</em>. Per topik: minimal {{ \App\Services\ExtraMaterial::MIN_SECTIONS }} bagian bacaan yang menjawab "mengapa", {{ \App\Services\ExtraMaterial::MIN_EXAMPLES }} contoh soal berlangkah, dan satu kaitan dengan kehidupan sehari-hari. Urutan topik sama dengan urutan di paket.</p>
                        @if($extraStatus['exists'])
                            <ul class="text-xs text-nyakola-forest/70 space-y-0.5">
                                @foreach($extraStatus['topics'] as $k => $t)<li><span class="font-bold text-nyakola-fresh">{{ $roman[$k] ?? $k + 1 }}</span> {{ $t['sections'] }} bagian · {{ $t['examples'] }} contoh · {{ $t['life'] ? 'ada kaitan sehari-hari' : 'tanpa kaitan sehari-hari' }}</li>@endforeach
                            </ul>
                        @endif
                        @if($extraReport)
                            <div class="rounded-2xl p-4 space-y-1 text-sm {{ $extraReport['ok'] ? 'bg-nyakola-mint/40 border border-nyakola-fresh/30' : 'bg-[#FCE6E2] border border-nyakola-coral/40' }}" role="status">
                                <p class="font-bold">{{ $extraReport['ok'] ? 'Materi pendalaman tersimpan' : 'Materi pendalaman ditolak' }}</p>
                                @foreach($extraReport['errors'] as $e)<p>✕ {{ $e }}</p>@endforeach
                                @foreach($extraReport['warnings'] as $w)<p class="text-nyakola-forest/80">• {{ $w }}</p>@endforeach
                            </div>
                        @endif
                        @if($extraWritable && $canEdit)
                            <form method="POST" action="{{ route('mentor.studio.extra', $module) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
                                @csrf
                                <x-file-input name="extra" accept=".json,application/json" required />
                                <button class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm shrink-0">{{ $extraStatus['exists'] ? 'Ganti materi pendalaman' : 'Unggah materi pendalaman' }}</button>
                            </form>
                            @error('extra')<p class="text-sm text-nyakola-forest font-semibold">{{ $message }}</p>@enderror
                            <p class="text-xs text-nyakola-forest/55">Format: lihat <a class="inline-flex items-center min-h-11 font-bold underline underline-offset-4" href="{{ route('mentor.studio.kit', 'contoh-materi-pendalaman') }}">contoh materi pendalaman Hukum Newton</a>. Teks boleh memakai &lt;b&gt;, &lt;i&gt;, &lt;sub&gt;, dan &lt;sup&gt;; tag lain dibuang.</p>
                        @elseif(! $extraWritable)
                            <p class="text-xs text-nyakola-forest/60">Materi pendalaman modul resmi ini dikelola langsung oleh tim NYAKOLA.</p>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Langkah 3 --}}
            <section id="langkah-3" class="scroll-mt-24 rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 sm:p-8 space-y-6 hc-panel"
                x-data="{ panel: @js($openPanel), type: @js($form['type']) }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold {{ $stepDone[3] ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-forest text-nyakola-yellow' }}">{{ $stepDone[3] ? '✓' : '3' }}</span>
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Bank soal</h2>
                    </div>
                </div>
                <p class="text-sm text-nyakola-forest/70 leading-relaxed">Ujian Ketuntasan mengambil {{ \App\Services\AssessmentService::MASTERY_SIZE }} soal acak dari bank ini, dan ujian ulang memilih soal yang belum pernah dilihat siswa. Bank yang besar dan beragam membuat siswa harus paham, bukan hafal.</p>

                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                    <div class="rounded-2xl bg-nyakola-cream/70 p-3"><dt class="text-[11px] text-nyakola-forest/60">Terverifikasi</dt><dd class="font-display font-extrabold text-2xl">{{ $bank['verified'] }}<span class="text-sm font-bold text-nyakola-forest/50">/{{ \App\Services\ModuleReadiness::BANK_TARGET }}</span></dd></div>
                    <div class="rounded-2xl bg-nyakola-cream/70 p-3"><dt class="text-[11px] text-nyakola-forest/60">Penalaran (HOTS)</dt><dd class="font-display font-extrabold text-2xl">{{ $bank['hots'] }}</dd></div>
                    <div class="rounded-2xl bg-nyakola-cream/70 p-3"><dt class="text-[11px] text-nyakola-forest/60">Uraian</dt><dd class="font-display font-extrabold text-2xl">{{ $bank['types']['essay'] }}</dd></div>
                    <div class="rounded-2xl {{ $bank['unreviewed'] ? 'bg-nyakola-yellow/40' : 'bg-nyakola-cream/70' }} p-3"><dt class="text-[11px] text-nyakola-forest/60">Perlu ditinjau</dt><dd class="font-display font-extrabold text-2xl">{{ $bank['unreviewed'] }}</dd></div>
                </dl>
                @if(array_filter($bank['types']))
                    <p class="text-xs text-nyakola-forest/65">
                        Per topik: @foreach($bank['per_topic'] as $k => $n)<span class="font-semibold">{{ $roman[$k] ?? $k + 1 }}</span> {{ $n }} · @endforeach lintas topik {{ $bank['cross_topic'] }}.
                        Bentuk: @foreach(array_filter($bank['types']) as $t => $n){{ \App\Models\QuestionItem::TYPE_LABELS[$t] }} {{ $n }}@if(! $loop->last), @endif @endforeach.
                    </p>
                @endif
                @if($canEdit)
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="panel = panel === 'manual' ? '' : 'manual'" :aria-expanded="panel === 'manual'" class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm" x-text="panel === 'manual' ? 'Tutup formulir' : '+ Tambah soal'">+ Tambah soal</button>
                    <button type="button" @click="panel = panel === 'ai' ? '' : 'ai'" :aria-expanded="panel === 'ai'" class="min-h-11 px-5 rounded-full border border-nyakola-forest/25 bg-white text-nyakola-forest text-sm font-bold hover:bg-nyakola-mint transition" x-text="panel === 'ai' ? 'Tutup panel AI' : 'Buat draf soal dengan AI'">Buat draf soal dengan AI</button>
                </div>

                @if($aiReport)
                    <p class="rounded-2xl p-4 text-sm font-semibold text-nyakola-forest {{ $aiReport['ok'] ? 'bg-nyakola-mint/40 border border-nyakola-fresh/30' : 'bg-nyakola-cream border border-nyakola-forest/15' }} hc-panel hc-ink" role="status">{{ $aiReport['message'] }}</p>
                @endif

                {{-- Draf soal AI --}}
                <section x-show="panel === 'ai'" x-cloak class="rounded-2xl border-2 border-nyakola-forest/10 p-5 space-y-4" aria-labelledby="ai-title">
                    <div class="space-y-1">
                        <h3 id="ai-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Buat draf soal dengan AI</h3>
                        <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted">AI bisa salah hitung. Semua hasilnya masuk sebagai <strong>Perlu ditinjau</strong> dan tidak tampil ke siswa sampai kamu memeriksa dan menyetujuinya.</p>
                    </div>
                    @if($aiAvailable)
                        <form method="POST" action="{{ route('mentor.studio.questions.draft', $module) }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false">
                            @csrf
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <label class="space-y-1"><span class="text-xs font-bold">Jumlah <x-field-mark /></span>
                                    <select name="count" class="w-full min-h-11 px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                        @foreach([5, 10] as $n)<option value="{{ $n }}" @selected(old('count') == $n)>{{ $n }} soal</option>@endforeach
                                    </select></label>
                                <label class="space-y-1"><span class="text-xs font-bold">Topik <x-field-mark /></span>
                                    <select name="draft_topic" class="w-full min-h-11 px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                        @foreach($topicOptions as $k => $numeral)<option value="{{ $k }}" @selected(old('draft_topic') === (string) $k)>Topik {{ $numeral }}</option>@endforeach
                                        <option value="" @selected(old('count') && old('draft_topic') === null)>Lintas topik</option>
                                    </select></label>
                                <label class="space-y-1"><span class="text-xs font-bold">Tingkat <x-field-mark /></span>
                                    <select name="draft_level" class="w-full min-h-11 px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                        <option value="dasar">Dasar (C1–C3)</option><option value="hots" @selected(old('draft_level') === 'hots')>Penalaran/HOTS (C4–C6)</option>
                                    </select></label>
                                <label class="space-y-1"><span class="text-xs font-bold">Bentuk <x-field-mark /></span>
                                    <select name="draft_type" class="w-full min-h-11 px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                        <option value="campuran">Campuran</option>
                                        @foreach(\App\Models\QuestionItem::TYPE_LABELS as $k => $l)<option value="{{ $k }}" @selected(old('draft_type') === $k)>{{ $l }}</option>@endforeach
                                    </select></label>
                            </div>
                            <p class="text-xs text-nyakola-forest/65 hc-muted">{{ $hotsHint }}</p>
                            @if($errors->draft->any())<p class="text-sm font-semibold text-nyakola-forest">{{ $errors->draft->first() }}</p>@endif
                            @unless(count($topics))<p class="text-xs text-nyakola-forest/65 hc-muted">Paket modul belum diunggah, jadi AI menyusun soal dari identitas modul. Cocokkan lagi topiknya setelah paketnya masuk.</p>@endunless
                            <button :disabled="busy" class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm disabled:opacity-60" x-text="busy ? 'Menyusun soal, tunggu sampai satu menit…' : 'Buat draf soal'">Buat draf soal</button>
                        </form>
                    @else
                        <p class="rounded-xl bg-nyakola-cream/70 p-4 text-sm text-nyakola-forest leading-relaxed hc-panel hc-ink">Bantuan AI belum aktif di server ini. Hubungi admin untuk mengaktifkannya. Sementara itu, kamu tetap bisa memakai "+ Tambah soal".</p>
                    @endif
                </section>

                {{-- Formulir soal --}}
                <form id="formulir-soal" x-show="panel === 'manual'" @if($openPanel !== 'manual') x-cloak @endif @if($errors->any() && old('type')) x-init="$nextTick(() => $el.scrollIntoView({ block: 'start' }))" @endif method="POST" action="{{ $editing ? route('mentor.studio.questions.update', [$module, $editing]) : route('mentor.studio.questions.store', $module) }}" class="scroll-mt-24 rounded-2xl border-2 border-nyakola-forest/10 p-5 space-y-4">
                    @csrf
                    @if($editing) @method('PATCH') @endif
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $editing ? 'Periksa dan ubah draf soal' : 'Tambah soal' }}</h3>
                    @if($errors->any() && old('type'))
                        <div class="p-3 rounded-xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm font-semibold" role="alert">@foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach</div>
                    @endif
                    <div class="grid sm:grid-cols-4 gap-3">
                        <label class="space-y-1"><span class="text-xs font-bold">Bentuk <x-field-mark /></span>
                            <select name="type" x-model="type" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                @foreach(\App\Models\QuestionItem::TYPE_LABELS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                            </select></label>
                        <label class="space-y-1"><span class="text-xs font-bold">Topik <x-field-mark /></span>
                            <select name="topic" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                @foreach($topicOptions as $k => $numeral)<option value="{{ $k }}" @selected($form['topic'] === (string) $k)>Topik {{ $numeral }}</option>@endforeach
                                <option value="" @selected($form['topic'] === '')>Lintas topik</option>
                            </select></label>
                        <label class="space-y-1"><span class="text-xs font-bold">Level kognitif <x-field-mark /></span>
                            <select name="level" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                @foreach(['C1' => 'C1 Mengingat', 'C2' => 'C2 Memahami', 'C3' => 'C3 Menerapkan', 'C4' => 'C4 Menganalisis (HOTS)', 'C5' => 'C5 Mengevaluasi (HOTS)', 'C6' => 'C6 Mencipta (HOTS)'] as $k => $l)<option value="{{ $k }}" @selected($form['level'] === $k)>{{ $l }}</option>@endforeach
                            </select></label>
                        <label class="space-y-1"><span class="text-xs font-bold">Tingkat kesulitan <x-field-mark /></span>
                            <select name="difficulty" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">
                                @foreach(['1' => 'Mudah', '2' => 'Sedang', '3' => 'Sulit'] as $k => $l)<option value="{{ $k }}" @selected($form['difficulty'] === (string) $k)>{{ $l }}</option>@endforeach
                            </select></label>
                    </div>
                    <p class="text-xs text-nyakola-forest/65 hc-muted">{{ $hotsHint }}</p>
                    <label class="block space-y-1"><span class="text-xs font-bold">Soal <x-field-mark /></span> <span class="text-xs text-nyakola-forest/55">Pakai konteks Indonesia yang dekat dengan siswa.</span>
                        <textarea name="stem" rows="3" required class="w-full px-4 py-3 rounded-xl border border-nyakola-forest/15">{{ $form['stem'] }}</textarea></label>

                    <div x-show="type === 'mcq' || type === 'multi'" class="space-y-2">
                        <p class="text-xs font-bold"><span x-text="type === 'multi' ? 'Pilihan (centang semua yang benar, minimal dua)' : 'Pilihan (centang satu yang benar)'">Pilihan</span> <x-field-mark /></p>
                        <p class="text-xs text-nyakola-forest/65 hc-muted">Isi minimal dua pilihan. Alasan pengecoh boleh kosong, tapi sangat membantu siswa memahami letak kelirunya.</p>
                        @foreach(['A', 'B', 'C', 'D', 'E'] as $i => $L)
                            <div class="grid sm:grid-cols-12 gap-2 items-start">
                                <label class="sm:col-span-1 flex items-center gap-2 pt-2.5 text-sm font-bold"><input type="checkbox" name="correct[]" value="{{ $L }}" :disabled="!(type === 'mcq' || type === 'multi')" @checked(in_array($form['type'], ['mcq', 'multi'], true) && in_array($L, $form['correct'], true))> {{ $L }}</label>
                                <input name="options[]" value="{{ $form['options'][$i] ?? '' }}" placeholder="Teks pilihan {{ $L }}{{ $i > 1 ? ' (opsional)' : '' }}" class="sm:col-span-6 px-3 py-2.5 rounded-xl border border-nyakola-forest/15 text-sm">
                                <input name="whys[]" value="{{ $form['whys'][$i] ?? '' }}" placeholder="Bila salah, miskonsepsinya apa? (opsional)" class="sm:col-span-5 px-3 py-2.5 rounded-xl border border-nyakola-forest/15 text-sm">
                            </div>
                        @endforeach
                    </div>
                    <div x-show="type === 'truefalse'" x-cloak class="flex gap-4 text-sm font-bold">
                        <span>Pernyataan di atas <x-field-mark /></span>
                        <label class="flex items-center gap-2"><input type="radio" name="correct[]" value="B" :disabled="type !== 'truefalse'" @checked($form['type'] === 'truefalse' && in_array('B', $form['correct'], true))> Benar</label>
                        <label class="flex items-center gap-2"><input type="radio" name="correct[]" value="S" :disabled="type !== 'truefalse'" @checked($form['type'] === 'truefalse' && in_array('S', $form['correct'], true))> Salah</label>
                    </div>
                    <div x-show="type === 'short'" x-cloak class="grid sm:grid-cols-3 gap-3">
                        <input type="hidden" name="tolerance" value="{{ $form['tolerance'] }}">
                        <label class="sm:col-span-2 space-y-1"><span class="text-xs font-bold">Jawaban yang diterima <x-field-mark /></span> <span class="text-xs text-nyakola-forest/55">pisahkan dengan titik koma. Cukup isi ini atau nilai angkanya.</span>
                            <input name="accepted" value="{{ $form['accepted'] }}" placeholder="mis. 20 N; 20 newton" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15"></label>
                        <label class="space-y-1"><span class="text-xs font-bold">Atau nilai angka <x-field-mark /></span>
                            <input name="numeric" type="number" step="any" value="{{ $form['numeric'] }}" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15"></label>
                    </div>
                    <div x-show="type === 'essay'" x-cloak class="space-y-3">
                        <label class="block space-y-1"><span class="text-xs font-bold">Jawaban model <x-field-mark /></span>
                            <textarea name="model_answer" rows="3" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">{{ $form['model_answer'] }}</textarea></label>
                        <label class="block space-y-1"><span class="text-xs font-bold">Rubrik <x-field-mark /></span> <span class="text-xs text-nyakola-forest/55">satu kriteria per baris, minimal dua. Dipakai AI untuk menilai dan ditampilkan ke siswa.</span>
                            <textarea name="rubric" rows="3" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">{{ $form['rubric'] }}</textarea></label>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <label class="sm:col-span-2 block space-y-1"><span class="text-xs font-bold">Pembahasan <x-field-mark /></span>
                            <textarea name="explanation" rows="2" required class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15">{{ $form['explanation'] }}</textarea></label>
                        <label class="block space-y-1"><span class="text-xs font-bold">Konsep <x-field-mark optional /></span>
                            <input name="concept" value="{{ $form['concept'] }}" placeholder="mis. resultan gaya" class="w-full px-3 py-2.5 rounded-xl border border-nyakola-forest/15"></label>
                    </div>
                    @if($editing)
                        <div class="flex flex-wrap items-center gap-2">
                            <button name="after" value="approve" class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Simpan dan setujui</button>
                            <button name="after" value="keep" class="min-h-11 px-5 py-3 rounded-full border border-nyakola-forest/25 text-nyakola-forest text-sm font-bold hover:bg-nyakola-mint transition">Simpan perubahan saja</button>
                            <a href="{{ route('mentor.studio.show', [$module, 'soal' => 'tinjau']) }}#langkah-3" class="inline-flex items-center min-h-11 px-3 text-sm font-bold text-nyakola-forest underline underline-offset-4 hc-ink">Batal</a>
                        </div>
                    @else
                        <button class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Simpan ke bank soal</button>
                    @endif
                </form>
                @endif

                {{-- Daftar soal --}}
                @if($bankTotal || $items->total())
                <nav class="flex flex-wrap gap-2 text-xs font-bold" aria-label="Saring soal">
                    @foreach(['semua' => 'Semua', 'tinjau' => 'Perlu ditinjau', 'aktif' => 'Terverifikasi'] as $k => $l)
                        <a href="{{ route('mentor.studio.show', [$module, 'soal' => $k]) }}#langkah-3" class="inline-flex items-center min-h-11 px-4 rounded-full {{ $filter === $k ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-forest/5 text-nyakola-forest' }}">{{ $l }}</a>
                    @endforeach
                </nav>
                @endif
                <ul class="divide-y divide-nyakola-forest/10">
                    @forelse($items as $item)
                        <li class="py-4 flex flex-col sm:flex-row gap-3 sm:items-start justify-between">
                            <div class="min-w-0 space-y-1.5">
                                <p class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                                    <span class="px-2 py-0.5 rounded-full bg-nyakola-mint">{{ $item->typeLabel() }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-nyakola-forest/5">{{ $item->topic_index !== null ? 'Topik '.($roman[$item->topic_index] ?? $item->topic_index + 1) : 'Lintas topik' }}</span>
                                    @if($item->cognitive_level)<span class="px-2 py-0.5 rounded-full bg-nyakola-forest/5">{{ $item->cognitive_level }}{{ $item->is_hots ? ' · Penalaran (HOTS)' : '' }}</span>@endif
                                    <span class="px-2 py-0.5 rounded-full bg-nyakola-forest/5">{{ ['package' => 'Paket', 'nyakola' => 'Bank NYAKOLA', 'mentor' => 'Mentor', 'ai' => 'AI', 'legacy' => 'Lama'][$item->source] ?? $item->source }}</span>
                                    @if($item->review_status === 'unreviewed')<span class="px-2 py-0.5 rounded-full bg-nyakola-yellow/50">Perlu ditinjau</span>@endif
                                    @if($item->review_status === 'rejected')<span class="px-2 py-0.5 rounded-full bg-[#FCE6E2] text-nyakola-forest">Ditolak</span>@endif
                                    @if($item->times_served)<span class="px-2 py-0.5 rounded-full bg-nyakola-forest/5">{{ (int) round($item->times_correct / $item->times_served * 100) }}% benar dari {{ $item->times_served }}×</span>@endif
                                </p>
                                @if($item->review_status === 'unreviewed')
                                    @php $ans = $item->answer_json ?? []; $itemRight = $ans['keys'] ?? array_filter([$ans['key'] ?? null]); @endphp
                                    <p class="text-sm text-nyakola-forest leading-relaxed">{{ $item->stem }}</p>
                                    @if($item->options_json)
                                        <ul class="space-y-1 text-sm text-nyakola-forest/85">
                                            @foreach($item->options_json as $o)
                                                @php $isRight = in_array($o['key'], $itemRight, true); @endphp
                                                <li class="{{ $isRight ? 'font-bold text-nyakola-forest' : '' }}">{{ $isRight ? '✓' : '·' }} {{ $item->type === 'truefalse' ? '' : $o['key'].'.' }} {{ $o['text'] }}
                                                    @if(! $isRight && ! empty($o['why']))<span class="block pl-4 text-xs text-nyakola-forest/65">Alasan pengecoh: {{ $o['why'] }}</span>@endif</li>
                                            @endforeach
                                        </ul>
                                    @elseif($item->type === 'short')
                                        <p class="text-sm"><strong>Jawaban:</strong> {{ implode('; ', $ans['accepted'] ?? []) ?: ($ans['numeric'] ?? '-') }}</p>
                                    @elseif($item->type === 'essay')
                                        <p class="text-sm"><strong>Jawaban model:</strong> {{ $ans['model_answer'] ?? '-' }}</p>
                                        <ul class="list-disc pl-5 text-xs text-nyakola-forest/75">@foreach($ans['rubric'] ?? [] as $r)<li>{{ $r }}</li>@endforeach</ul>
                                    @endif
                                    @if($item->explanation)<p class="text-xs text-nyakola-forest/75 leading-relaxed"><strong>Pembahasan:</strong> {{ $item->explanation }}</p>@endif
                                @else
                                    <p class="text-sm text-nyakola-forest leading-relaxed">{{ \Illuminate\Support\Str::limit($item->stem, 240) }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2 shrink-0">
                                @if($canEdit && $item->review_status === 'unreviewed')
                                    <a href="{{ route('mentor.studio.show', [$module, 'soal' => 'tinjau', 'ubah' => $item->id]) }}#formulir-soal" class="inline-flex items-center min-h-11 px-4 rounded-full border border-nyakola-forest/25 text-xs font-bold hover:bg-nyakola-mint transition">Ubah</a>
                                    <form method="POST" action="{{ route('mentor.studio.questions.review', [$module, $item]) }}">@csrf<input type="hidden" name="decision" value="verified"><button class="min-h-11 px-4 rounded-full bg-nyakola-forest text-white text-xs font-bold">Setujui</button></form>
                                    <form method="POST" action="{{ route('mentor.studio.questions.review', [$module, $item]) }}">@csrf<input type="hidden" name="decision" value="rejected"><button class="min-h-11 px-4 rounded-full bg-nyakola-forest/5 text-xs font-bold">Tolak</button></form>
                                @endif
                                @if($canEdit && $item->source !== 'package')
                                    <form method="POST" action="{{ route('mentor.studio.questions.delete', [$module, $item]) }}" onsubmit="return confirm('Hapus soal ini dari bank?')">@csrf @method('DELETE')<button class="min-h-11 px-4 rounded-full text-xs font-bold text-nyakola-forest hover:bg-[#FCE6E2]">Hapus</button></form>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-sm text-nyakola-forest/60">{{ $bankTotal ? 'Tidak ada soal dengan status ini.' : 'Belum ada soal di bank ini. Mulai dari + Tambah soal atau Buat draf soal dengan AI.' }}</li>
                    @endforelse
                </ul>
                @if($items->hasPages())
                    @php $items->fragment('langkah-3'); @endphp
                    <nav class="flex items-center justify-between text-xs font-bold" aria-label="Halaman daftar soal">
                        <span class="text-nyakola-forest/60">Soal {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }}</span>
                        <span class="flex gap-2">
                            @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" class="px-3 py-1.5 rounded-full bg-nyakola-forest/5">← Sebelumnya</a>@endif
                            @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" class="px-3 py-1.5 rounded-full bg-nyakola-forest/5">Berikutnya →</a>@endif
                        </span>
                    </nav>
                @endif
            </section>

            {{-- Langkah 4 --}}
            <section id="langkah-4" class="scroll-mt-24 rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 sm:p-8 space-y-4 hc-panel">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold bg-nyakola-forest text-nyakola-yellow">4</span>
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pratinjau sebagai siswa</h2>
                </div>
                <p class="text-sm text-nyakola-forest/70">Sebelum mengajukan, coba sendiri di layar ponsel dan laptop:</p>
                <ul class="text-sm text-nyakola-forest/80 space-y-1.5 list-disc pl-5">
                    <li>Setiap topik dari materi sampai latihan, termasuk Panduan Aru dan dua percobaan.</li>
                    <li>Misi dengan jawaban salah lalu benar. Misi tidak boleh lulus hanya dengan menonton demo.</li>
                    <li>Pilihan benar dan salah pada soal, lalu periksa pembahasan dan alasan miskonsepsinya.</li>
                    <li>Muat ulang halaman di tengah topik: progres harus tetap ada.</li>
                    <li>Contoh hitungan keyakinan: 8 benar dengan "Sangat yakin" dan 2 salah dengan "Masih ragu" memberi skor 80% dan skor keyakinan 85. Bila satu jawaban salah dijawab "Sangat yakin", skor keyakinan turun menjadi 83 dan muncul <i>yakin tapi keliru</i>.</li>
                </ul>
                @if($hasPackage)
                    <a href="{{ route('learn.overview', $module->slug) }}" target="_blank" rel="noopener" class="inline-flex px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Buka pratinjau ↗</a>
                @else
                    <p class="text-sm font-semibold text-nyakola-forest/60">Pratinjau tersedia setelah paket diunggah.</p>
                @endif
            </section>

            @include('mentor.partials.module-history')
        </div>

        {{-- Daftar periksa & langkah 5 --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto lg:rounded-[2rem] space-y-4">
            <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-6 space-y-4" aria-labelledby="ready-title">
                <h2 id="ready-title" class="font-display font-bold text-lg text-white">Daftar periksa</h2>
                @foreach(['Wajib' => true, 'Saran kualitas (opsional)' => false] as $group => $req)
                    {{-- Materi pendalaman hanya bisa diunggah sebagai JSON, jadi tidak ditagih sebagai saran di sini. --}}
                    @php $groupChecks = collect($check['checks'])->where('required', $req)->where('key', '!=', 'extra'); @endphp
                    {{-- Saran kualitas terlipat supaya tombol di bawahnya selalu mudah dijangkau. --}}
                    <{{ $req ? 'div' : 'details' }} class="space-y-2" data-group="{{ $req ? 'wajib' : 'saran' }}">
                        <{{ $req ? 'p' : 'summary' }} class="text-[11px] font-bold uppercase tracking-wider text-nyakola-yellow {{ $req ? '' : 'cursor-pointer min-h-11 leading-[2.75rem]' }}">{{ $group }} <span class="normal-case tracking-normal font-semibold text-nyakola-mint/85">· {{ $groupChecks->where('ok', true)->count() }}/{{ $groupChecks->count() }} terpenuhi</span></{{ $req ? 'p' : 'summary' }}>
                        <ul class="space-y-2">
                            @foreach($groupChecks as $c)
                                @php
                                    // Merah hanya untuk yang sudah diisi tetapi tidak lolos, atau setelah pengajuan ditolak. Yang belum diisi netral.
                                    $uploadFailed = $c['key'] === 'package' && $uploadReport && ! $uploadReport['ok'];
                                    $state = $c['ok'] ? 'ok' : ($req && ($c['failed'] || $uploadFailed || $submitFailed) ? 'failed' : 'todo');
                                @endphp
                                <li class="flex gap-2.5 text-sm" data-check="{{ $c['key'] }}" data-state="{{ $state }}">
                                    <span class="shrink-0 w-5 h-5 mt-0.5 rounded-full flex items-center justify-center text-[11px] font-bold {{ ['ok' => 'bg-nyakola-fresh text-white', 'failed' => 'bg-nyakola-coral text-white', 'todo' => 'border-2 border-white/35'][$state] }}" aria-hidden="true">{{ ['ok' => '✓', 'failed' => '!', 'todo' => ''][$state] }}</span>
                                    <span><span class="font-semibold text-white">{{ $c['label'] }}</span><span class="sr-only">{{ ['ok' => ' (terpenuhi)', 'failed' => ' (perlu diperbaiki)', 'todo' => ' (belum diisi)'][$state] }}</span>
                                        <span class="block text-xs text-nyakola-mint/75">{{ $state === 'failed' && $uploadFailed ? 'Berkas terakhir belum lolos. Lihat catatannya di langkah 2.' : $c['detail'] }}</span></span>
                                </li>
                            @endforeach
                        </ul>
                    </{{ $req ? 'div' : 'details' }}>
                @endforeach

                <div class="pt-3 border-t border-white/10 space-y-2">
                    @if($module->isArchived())
                        <p class="text-sm font-semibold text-white">Modul ini arsip. Isinya tersimpan dan hanya bisa dibaca.{{ $module->isRestorable() ? ' Admin bisa mengembalikannya ke slot asalnya dari Panel admin.' : '' }}</p>
                    @elseif($revision)
                        <a href="{{ route('mentor.studio.show', $revision) }}" class="w-full inline-flex justify-center px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Buka revisi yang berjalan →</a>
                        <p class="text-xs text-nyakola-mint/75">{{ $revision->status === 'pending_review' ? 'Revisinya menunggu tinjauan admin.' : 'Revisinya masih disusun.' }}{{ $module->status === 'published' ? ' Siswa memakai versi terbit ini.' : '' }}</p>
                    @elseif($module->status === 'draft')
                        @php $canSubmit = $check['ready'] && ($changes === null || $changes['any']); @endphp
                        <form method="POST" action="{{ route('mentor.studio.submit', $module) }}">@csrf
                            <button @disabled(! $canSubmit) class="w-full px-6 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40 disabled:cursor-not-allowed">5 · {{ $module->isRevision() ? 'Ajukan revisi' : 'Ajukan ke admin' }}</button>
                        </form>
                        @if($canEdit)
                            {{-- Mengirim formulir Langkah 1 supaya perubahan yang belum disimpan ikut tersimpan. --}}
                            <button type="submit" form="form-identitas" name="after" value="dashboard"
                                @click="const f = document.getElementById('form-identitas'); if (! f.checkValidity()) { $event.preventDefault(); identityOpen = true; $nextTick(() => f.reportValidity()); }"
                                class="w-full min-h-11 px-6 py-3 rounded-full border border-white/30 text-sm font-bold text-white hover:bg-white/10 transition">Simpan &amp; kembali ke Ruang mentor</button>
                        @endif
                        <p class="text-xs text-nyakola-mint/75">{{ ! $check['ready'] ? 'Tombol aktif setelah semua syarat wajib terpenuhi.' : ($canSubmit ? 'Semua syarat wajib terpenuhi. Saran kualitas boleh dilengkapi sambil menunggu tinjauan.' : 'Tombol aktif setelah ada yang berbeda dari versi terbit.') }}</p>
                    @elseif($module->status === 'pending_review')
                        @if($isAdmin)
                            <form method="POST" action="{{ route('admin.modules.approve', $module) }}" class="space-y-3">@csrf
                                <input type="hidden" name="pengajuan" value="{{ $module->internal('pengajuan')['nomor'] ?? '' }}">
                                <label class="flex items-start gap-3 min-h-11 text-sm text-white"><input type="checkbox" name="tinjauan" value="1" required class="mt-0.5 w-5 h-5 shrink-0 accent-nyakola-fresh"><span>Materi, kunci jawaban, dan studionya sudah kutinjau.</span></label>
                                <button @disabled(! $check['ready']) class="w-full px-6 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40">{{ $module->isRevision() ? 'Terbitkan revisi' : 'Terbitkan modul' }}</button>
                            </form>
                            <details class="text-sm" @if($errors->has('revision_note')) open @endif>
                                <summary class="cursor-pointer min-h-11 flex items-center font-bold text-nyakola-cream">Kembalikan untuk revisi</summary>
                                <form method="POST" action="{{ route('admin.modules.return', $module) }}" class="space-y-2">@csrf
                                    <label class="block space-y-1"><span class="text-sm font-bold text-white">Catatan revisi <x-field-mark /></span> <span class="block text-xs text-nyakola-mint/80">Sebutkan bagian yang perlu diperbaiki, mis. "Misi Topik II belum punya nilai gagal."</span>
                                        <textarea name="revision_note" rows="3" required minlength="5" maxlength="1000" class="nyakola-input">{{ old('revision_note') }}</textarea></label>
                                    @error('revision_note')<p class="text-xs font-semibold text-white">{{ $message }}</p>@enderror
                                    <button class="min-h-11 px-5 rounded-full bg-white/15 text-white text-sm font-bold">Kirim catatan revisi</button>
                                </form>
                            </details>
                        @else
                            <p class="text-sm font-semibold text-white">Menunggu tinjauan admin. Isinya dikunci supaya yang ditinjau sama dengan yang terbit.</p>
                            <form method="POST" action="{{ route('mentor.studio.withdraw', $module) }}">@csrf
                                <button class="w-full min-h-11 px-6 py-3 rounded-full bg-white/10 text-white text-sm font-bold hover:bg-white/20">Tarik kiriman untuk diubah</button>
                            </form>
                        @endif
                    @elseif($module->status === 'published')
                        <p class="text-sm font-semibold text-white">{{ $module->isFlagship() ? 'Modul resmi ini sudah terbit.' : 'Modul ini sudah terbit.' }}</p>
                        @if(! $module->isFlagship())
                            <form method="POST" action="{{ route('mentor.studio.revision', $module) }}">@csrf
                                <button class="w-full px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Buat revisi</button>
                            </form>
                            <p class="text-xs text-nyakola-mint/75">Revisi adalah salinan kerja. Siswa tetap memakai versi terbit sampai admin menyetujuinya.</p>
                        @endif
                    @endif
                    @if($module->isRevision() && ($isAdmin || $module->status === 'draft'))
                        <form method="POST" action="{{ route('mentor.studio.revision.cancel', $module) }}" @submit.prevent="openConfirm($event, 'Batalkan revisi ini?', 'Perubahanmu tidak dipakai. Versi terbit dan progres siswa tidak berubah.')">@csrf @method('DELETE')
                            <button class="w-full min-h-11 px-6 py-3 rounded-full text-sm font-bold text-white underline underline-offset-4">Batalkan revisi</button>
                        </form>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection

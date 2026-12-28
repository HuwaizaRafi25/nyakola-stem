{{-- Pemilik dan riwayat modul. Butuh: $module, $mentors (kosong untuk mentor). --}}
@php
    $labels = \App\Services\ModuleHistory::LABELS;
    $events = array_reverse($module->internal('riwayat'));
    $gone = $module->author === null ? $module->internal('penyusun_asal') : [];
    $canTransfer = $isAdmin && ! $module->isFlagship() && ! $module->isRevision() && ! $module->neverOwned() && $module->status !== 'coming_soon';
@endphp
@if($events || $canTransfer || $gone)
    <section id="riwayat" class="scroll-mt-24 rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 sm:p-8 space-y-5 hc-panel">
        <div class="space-y-1">
            <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pemilik dan riwayat modul</h2>
            <p class="text-sm text-nyakola-forest/75 hc-muted">Penyusun: <strong class="text-nyakola-forest hc-ink">{{ $module->authorName() ?? 'Tim NYAKOLA' }}</strong>{{ $gone ? ' · akunnya sudah dihapus, modul dan namanya tetap tersimpan' : '' }}</p>
        </div>
        @if($events)
            <ol class="space-y-3 text-sm">
                @foreach($events as $e)
                    <li class="border-l-2 border-nyakola-fresh/40 pl-4">
                        <p class="font-bold text-nyakola-forest hc-ink">{{ $labels[$e['jenis']] ?? $e['jenis'] }}@if(! empty($e['versi'])) · versi {{ $e['versi'] }}@endif</p>
                        <p class="text-xs text-nyakola-forest/70 hc-muted">{{ \Illuminate\Support\Carbon::parse($e['pada'])->timezone(config('app.timezone'))->translatedFormat('j F Y, H.i') }}@if(! empty($e['oleh']['nama'])) · oleh {{ $e['oleh']['nama'] }}@endif</p>
                        @if(! empty($e['dari']['nama']))<p class="text-nyakola-forest/80 hc-muted">{{ $e['dari']['nama'] }}@if(! empty($e['ke']['nama'])) → {{ $e['ke']['nama'] }}@endif</p>@endif
                        @if(! empty($e['catatan']))<p class="text-nyakola-forest/80 hc-muted whitespace-pre-line">{{ $e['catatan'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada catatan. Riwayat terisi saat modul terbit, direvisi, dikembalikan, atau berpindah pemilik.</p>
        @endif
        @if($canTransfer)
            <details class="rounded-2xl bg-nyakola-cream/50 p-4 text-sm hc-panel" @if($errors->has('mentor_id') || old('mentor_id')) open @endif>
                <summary class="cursor-pointer min-h-11 flex items-center font-bold text-nyakola-forest hc-ink">Alihkan ke mentor lain</summary>
                <form method="POST" action="{{ route('admin.modules.transfer', $module) }}" class="mt-3 space-y-3">
                    @csrf
                    <label class="block space-y-1.5"><span class="font-bold">Mentor penerima</span>
                        <select name="mentor_id" required class="w-full min-h-11 px-4 py-3 rounded-2xl bg-white border border-nyakola-forest/15">
                            <option value="">Pilih mentor</option>
                            @foreach($mentors->where('id', '!=', $module->author_id) as $m)<option value="{{ $m->id }}" @selected((string) old('mentor_id') === (string) $m->id)>{{ $m->name }}{{ $m->institution ? ' · '.$m->institution : '' }}</option>@endforeach
                        </select></label>
                    @error('mentor_id')<p class="font-semibold text-nyakola-forest hc-ink">{{ $message }}</p>@enderror
                    <label class="block space-y-1.5"><span class="font-bold">Alasan</span> <span class="text-xs text-nyakola-forest/70 hc-muted">Tercatat di riwayat modul.</span>
                        <input name="catatan" value="{{ old('catatan') }}" required minlength="5" maxlength="500" class="w-full px-4 py-3 rounded-2xl bg-white border border-nyakola-forest/15"></label>
                    <button class="min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Alihkan kepemilikan</button>
                </form>
            </details>
        @endif
    </section>
@endif

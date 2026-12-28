@props(['optional' => false, 'note' => null])
{{-- Penanda kolom formulir: bintang untuk wajib, lencana "Opsional" untuk yang boleh kosong. --}}
@if($optional)<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-nyakola-forest/5 text-[11px] font-semibold text-nyakola-forest/70 align-middle hc-muted">Opsional{{ $note ? ' · '.$note : '' }}</span>@else<span class="font-bold text-nyakola-coral" aria-hidden="true">*</span><span class="sr-only"> (wajib)</span>@endif

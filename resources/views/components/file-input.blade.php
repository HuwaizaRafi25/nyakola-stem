@props(['name', 'accept' => null, 'required' => false, 'placeholder' => 'Belum ada berkas dipilih'])
{{-- Pemilih berkas bertema NYAKOLA. Tombol bawaan browser berbahasa Inggris ("Choose File") disembunyikan; input aslinya tetap ada untuk formulir dan pembaca layar. --}}
<label {{ $attributes->merge(['class' => 'relative inline-flex items-center gap-3 min-h-11 max-w-full cursor-pointer']) }} x-data="{ file: '' }">
    <input type="file" name="{{ $name }}" @if($accept) accept="{{ $accept }}" @endif @required($required)
        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" @change="file = $event.target.files[0]?.name || ''">
    <span class="shrink-0 inline-flex items-center min-h-11 px-4 rounded-full bg-nyakola-forest text-nyakola-cream text-sm font-bold">Pilih berkas</span>
    <span class="text-sm text-nyakola-forest/70 truncate min-w-0 hc-muted" x-text="file || @js($placeholder)">{{ $placeholder }}</span>
</label>

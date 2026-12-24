@props(['id', 'name' => null])
{{--
    Kolom kata sandi dengan tombol mata untuk menampilkan atau menyembunyikan isinya.
    Tanpa JS, kolomnya tetap kolom sandi biasa. Atribut lain (autocomplete, required, minlength, x-model) diteruskan ke <input>.
--}}
<div class="relative" x-data="{ show: false }">
    <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" :type="show ? 'text' : 'password'"
        {{ $attributes->merge(['class' => 'nyakola-input']) }} style="padding-right: 3.5rem">
    <button type="button" @click="show = !show"
        aria-controls="{{ $id }}" aria-label="Tampilkan kata sandi" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="show ? 'true' : 'false'"
        class="absolute top-1/2 right-1.5 -translate-y-1/2 grid place-items-center w-11 h-11 rounded-full text-nyakola-forest/65 hover:text-nyakola-forest hover:bg-nyakola-mint focus-visible:outline-2 focus-visible:outline-nyakola-fresh transition hc-ink">
        <svg x-show="!show" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg x-show="show" style="display:none" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-2.6 3.6M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>
    </button>
</div>

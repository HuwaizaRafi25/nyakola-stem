@props(['active' => true])
{{-- Ikon runtut: tunas yang tumbuh. Abu-abu bila hari ini belum belajar. --}}
<svg viewBox="0 0 16 16" aria-hidden="true" {{ $attributes->merge(['class' => 'inline-block']) }}>
    <path d="M8 15V7.5" stroke="{{ $active ? '#2F7A4F' : '#9AA79F' }}" stroke-width="1.8" stroke-linecap="round"/>
    <path d="M8 8.5C8 5 5.6 3 2.4 3.2 2.3 6.4 4.6 8.6 8 8.5Z" fill="{{ $active ? '#68AC7B' : '#C3CCC6' }}"/>
    <path d="M8 7C8 3.6 10.3 1.4 13.6 1.5 13.7 4.8 11.4 7.1 8 7Z" fill="{{ $active ? '#398B60' : '#B0BAB3' }}"/>
</svg>

@props(['icon' => 'leaf', 'earned' => true])
{{-- Lencana: bentuk daun bersudut dengan simbol. Abu-abu bila belum diraih. --}}
@php
    $fill = $earned ? '#123F30' : '#E3E7E2';
    $ink = $earned ? '#FED13A' : '#A5AFA8';
@endphp
<svg viewBox="0 0 48 48" aria-hidden="true" {{ $attributes->merge(['class' => 'inline-block']) }}>
    <path d="M24 3 41 12.5v23L24 45 7 35.5v-23Z" fill="{{ $fill }}"/>
    <path d="M24 7.5 37.5 15v18L24 40.5 10.5 33V15Z" fill="none" stroke="{{ $ink }}" stroke-opacity=".35" stroke-width="1.2"/>
    <g stroke="{{ $ink }}" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        @switch($icon)
            @case('sprout')<path d="M24 33v-9M24 25c0-5-3.5-8-8-7.6 0 4.6 3.4 7.8 8 7.6ZM24 22c0-5 3.4-8 8-7.8 0 4.7-3.4 7.9-8 7.8Z"/>@break
            @case('drop')<path d="M24 13c4.6 5.5 7.5 9.4 7.5 13a7.5 7.5 0 0 1-15 0c0-3.6 2.9-7.5 7.5-13Z"/>@break
            @case('star')<path d="m24 13 3.2 6.6 7.3 1-5.3 5.1 1.3 7.2L24 29.5l-6.5 3.4 1.3-7.2-5.3-5.1 7.3-1Z"/>@break
            @case('stone')<path d="M14 31c0-7 4.6-13 11-13 5.6 0 9 4.4 9 9.6 0 3.2-2 5.4-5 5.4H17c-1.8 0-3-.8-3-2ZM21 25c1.6-1.6 4-2 6-1"/>@break
            @case('flask')<path d="M20 13h8M21.5 13v7l-6 10.5c-.8 1.5.2 3.5 2 3.5h13c1.8 0 2.8-2 2-3.5l-6-10.5v-7M18.5 27h11"/>@break
            @case('scale')<path d="M24 13v20M17 33h14M14 18h20M14 18l-4 8a4 4 0 0 0 8 0Zm20 0-4 8a4 4 0 0 0 8 0Z"/>@break
            @case('turn')<path d="M16 22a8 8 0 1 1 2.4 8.6M16 15v7h7"/>@break
            @case('hand')<path d="M16 26.5V20a2 2 0 0 1 4 0v-4a2 2 0 0 1 4 0v-1a2 2 0 0 1 4 0v2a2 2 0 0 1 4 0v9c0 4.4-3.6 8-8 8h-1.5c-2.5 0-4.4-1-5.8-3.2L16 27"/>@break
            @case('people')<path d="M18.5 22a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM29.5 22a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM12 33c0-4 3-7 6.5-7s6.5 3 6.5 7M23 33c0-4 3-7 6.5-7S36 29 36 33"/>@break
            @default<path d="M16 32c0-10 6-16 16-16 0 10-6 16-16 16ZM16 32l9-9"/>
        @endswitch
    </g>
</svg>

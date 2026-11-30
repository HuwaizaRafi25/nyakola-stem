@props(['name' => 'bara-badak', 'alt' => 'Ilustrasi Nyakola'])

@php
    $assetMap = [
        'raka-komodo' => 'raka_main.png',
        'raka-main' => 'raka_main.png',
        'raka-curious' => 'raka_curious.png',
        'raka-happy' => 'raka_happy.png',
        'raka-proud' => 'raka_proud.png',
        'raka-reading' => 'raka_reading.png',
        'raka-ready' => 'raka_ready.png',
        'raka-surprised' => 'raka_surprised.png',
        'raka-thinking' => 'raka_thinking.png',
        'raka-teaching' => 'Raka Komodo Mengajar di Papan Tulis.png',
        'raka-observing' => 'Raka Mengamati dengan Kaca Pembesar.png',
        'raka-digital' => 'Raka Si Komodo Ceria dengan Laptop.png',
        'raka-celebrate' => 'raka_proud.png',

        'aru-cendrawasih' => 'aru_main.png',
        'aru-main' => 'aru_main.png',
        'aru-curious' => 'aru_curious.png',
        'aru-happy' => 'aru_happy.png',
        'aru-observing' => 'aru_observing.png',
        'aru-proud' => 'aru_proud.png',
        'aru-reading' => 'aru_reading.png',
        'aru-ready' => 'aru_ready.png',
        'aru-surprised' => 'aru_surprised.png',
        'aru-teaching' => 'aru_teaching.png',
        'aru-thinking' => 'aru_thinking.png',
        'aru-digital' => 'Maskot Burung Ceria dengan Laptop Hijau.png',
        'tara-cendrawasih' => 'aru_main.png',
        'tara-main' => 'aru_main.png',
        'tara-curious' => 'aru_curious.png',
        'tara-happy' => 'aru_happy.png',
        'tara-observing' => 'aru_observing.png',
        'tara-proud' => 'aru_proud.png',
        'tara-reading' => 'aru_reading.png',
        'tara-ready' => 'aru_ready.png',
        'tara-surprised' => 'aru_surprised.png',
        'tara-teaching' => 'aru_teaching.png',
        'tara-thinking' => 'aru_thinking.png',
        'tara-digital' => 'Maskot Burung Ceria dengan Laptop Hijau.png',

        'bara-badak' => 'bara_main.png',
        'badak-main' => 'bara_main.png',
        'bara-main' => 'bara_main.png',
        'bara-stand' => 'bara_ready.png',
        'bara-curious' => 'bara_curious.png',
        'bara-digital' => 'bara_digital.png',
        'bara-happy' => 'bara_happy.png',
        'bara-observing' => 'bara_observing.png',
        'bara-proud' => 'bara_proud.png',
        'bara-reading' => 'bara_reading.png',
        'bara-ready' => 'bara_ready.png',
        'bara-surprised' => 'bara_surprised.png',
        'bara-thinking' => 'bara_thinking.png',
        'bara-teaching' => 'bara_teaching.png',

        'mega-mendung' => 'megamendung.png',
        'megamendung' => 'megamendung.png',
        'sulur-flora' => 'sulur_bunga.png',
        'sulur-bunga' => 'sulur_bunga.png',
    ];

    $customAsset = null;
    if (isset($assetMap[$name])) {
        $mappedFile = $assetMap[$name];
        if (file_exists(public_path("images/nyakola/{$mappedFile}"))) {
            $customAsset = asset('images/nyakola/' . rawurlencode($mappedFile));
        }
    }

    if (!$customAsset) {
        foreach (['png', 'webp', 'svg'] as $ext) {
            $relative = "images/nyakola/{$name}.{$ext}";
            if (file_exists(public_path($relative))) {
                $customAsset = asset($relative);
                break;
            }
        }
    }
@endphp

@if($customAsset)
    <img src="{{ $customAsset }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'object-contain select-none', 'decoding' => 'async']) }}>
@else
    <img src="{{ asset('images/nyakola/bara_main.png') }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'object-contain select-none', 'decoding' => 'async']) }}>
@endif

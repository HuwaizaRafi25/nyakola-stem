@extends('layouts.app', ['title' => 'Terlalu banyak percobaan — NYAKOLA'])

@section('content')
    @include('errors.partials.body', [
        'code' => 429,
        'heading' => 'Pelan-pelan dulu, ya',
        'text' => 'Ada terlalu banyak permintaan dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.',
        'mascot' => 'raka-thinking',
        'mascotAlt' => 'Raka menunggu',
        'retry' => true,
    ])
@endsection

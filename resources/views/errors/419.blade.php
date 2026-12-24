@extends('layouts.app', ['title' => 'Sesi kedaluwarsa — NYAKOLA'])

@section('content')
    @include('errors.partials.body', [
        'code' => 419,
        'heading' => 'Sesimu sudah kedaluwarsa',
        'text' => 'Halaman ini terbuka terlalu lama, jadi formulirnya tidak bisa dikirim. Muat ulang halaman, lalu kirim lagi.',
        'mascot' => 'aru-thinking',
        'mascotAlt' => 'Aru berpikir',
        'retry' => true,
    ])
@endsection

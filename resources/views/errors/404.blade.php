@extends('layouts.app', ['title' => 'Halaman tidak ditemukan — NYAKOLA'])

@section('content')
    @include('errors.partials.body', [
        'code' => 404,
        'heading' => 'Raka belum menemukan halaman ini',
        'text' => 'Mungkin tautannya salah ketik atau halamannya sudah dipindah. Kamu bisa mulai lagi dari katalog modul.',
        'mascot' => 'raka-curious',
        'mascotAlt' => 'Raka mencari halaman',
        'retry' => false,
    ])
@endsection

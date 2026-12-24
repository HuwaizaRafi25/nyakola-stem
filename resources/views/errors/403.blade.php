@extends('layouts.app', ['title' => 'Halaman khusus peran lain — NYAKOLA'])

@section('content')
    @php
        // Pesan bawaan Laravel berbahasa Inggris; pakai pesan sendiri kalau begitu.
        $reason = $exception->getMessage();
        if ($reason === '' || str_starts_with($reason, 'This action')) {
            $reason = 'Akunmu tidak punya akses ke halaman ini. Kalau menurutmu ini keliru, hubungi admin sekolahmu.';
        }
    @endphp
    @include('errors.partials.body', [
        'code' => 403,
        'heading' => 'Halaman ini untuk peran lain',
        'text' => $reason,
        'mascot' => 'bara-surprised',
        'mascotAlt' => 'Bara terkejut',
        'retry' => false,
    ])
@endsection

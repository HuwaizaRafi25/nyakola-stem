{{-- Tindak lanjut satu temuan di Ruang mentor. $module: modulnya. $own: disusun akun ini. $bank: arahkan ke bank soalnya. --}}
@php $actionLink = 'inline-flex items-center min-h-11 text-xs font-bold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest hc-ink'; @endphp
<div class="flex flex-wrap gap-x-5">
    @if($own)
        <a href="{{ $module->manageUrl().(($bank ?? false) && $module->isPackage() ? '#langkah-3' : '') }}" class="{{ $actionLink }}">{{ $module->isPackage() ? (($bank ?? false) ? 'Buka di Bank soal' : 'Buka di Studio') : 'Kelola bab & soal' }}</a>
    @else
        <a href="{{ route('learn.overview', $module->slug) }}" class="{{ $actionLink }}">Lihat modul</a>
    @endif
    <a href="{{ route('forum.index', ['modul' => $module->slug]) }}" class="{{ $actionLink }}">Bahas di Balai Karsa</a>
</div>

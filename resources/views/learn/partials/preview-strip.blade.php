{{-- Bar pratinjau staf. Bentuk dan bunyinya sama dengan bar pratinjau di pemutar paket. --}}
<div class="px-4 py-3 rounded-2xl bg-nyakola-mint text-sm text-nyakola-forest flex flex-wrap items-center justify-between gap-x-4 gap-y-2 hc-panel">
    <span class="hc-ink">Mode pratinjau {{ $user->isAdmin() ? 'admin' : 'mentor' }}: semua tahap terbuka untuk ditinjau. Progresmu tidak dicatat.</span>
    @if($canManage ?? false)
        <a href="{{ $module->manageUrl() }}" class="inline-flex items-center min-h-11 font-bold text-nyakola-fresh underline underline-offset-4 hc-ink">{{ $manageLabel ?? 'Ubah bab & soal' }} →</a>
    @endif
</div>

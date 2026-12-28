{{-- Tab "Lamaran mentor" di panel admin: tambah mentor langsung, tautan undangan, antrean, dan riwayat tinjauan. --}}
@php $mentorErrors = $errors->getBag('mentor'); @endphp
<div class="nyakola-surface-mint rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel" x-data="{ adding: @js($mentorErrors->any()), access: @js(old('access', 'link')) }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1 max-w-xl">
            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Lamaran Mentor</h2>
            <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">Pelamar mengisi formulir di <a href="{{ route('mentor-apply.create') }}" class="font-bold underline underline-offset-4">/gabung-mentor</a>. Akunnya baru dibuat setelah kamu menyetujui.</p>
        </div>
        <button type="button" @click="adding = !adding" :aria-expanded="adding" class="min-h-11 px-6 rounded-full nyakola-btn-primary text-sm" x-text="adding ? 'Tutup formulir' : '+ Tambah Mentor'">+ Tambah Mentor</button>
    </div>

    <form x-show="adding" x-cloak action="{{ route('admin.mentors.store') }}" method="POST" class="rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 p-5 space-y-4 hc-panel">
        @csrf
        <p class="text-sm text-nyakola-forest/75 hc-muted">Untuk staf internal atau mentor yang sudah kamu kenal, tanpa formulir lamaran.</p>
        @if($mentorErrors->any())
            <div class="rounded-xl bg-[#FCE6E2] border border-nyakola-coral/40 px-4 py-3 text-sm font-semibold text-nyakola-forest" role="alert">
                @foreach(array_unique($mentorErrors->all()) as $err)<p>{{ $err }}</p>@endforeach
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <label class="space-y-1"><span class="text-sm font-bold text-nyakola-forest hc-ink">Nama lengkap <x-field-mark /></span>
                <input name="name" value="{{ $mentorErrors->any() ? old('name') : '' }}" required maxlength="120" class="nyakola-input"></label>
            <label class="space-y-1"><span class="text-sm font-bold text-nyakola-forest hc-ink">Email <x-field-mark /></span>
                <input type="email" name="email" value="{{ $mentorErrors->any() ? old('email') : '' }}" required maxlength="190" autocomplete="off" class="nyakola-input"></label>
            <label class="space-y-1"><span class="text-sm font-bold text-nyakola-forest hc-ink">Sekolah atau instansi <x-field-mark /></span>
                <input name="institution" value="{{ $mentorErrors->any() ? old('institution') : '' }}" required maxlength="120" class="nyakola-input"></label>
        </div>
        <fieldset class="space-y-2">
            <legend class="text-sm font-bold text-nyakola-forest hc-ink">Bidang <x-field-mark /></legend>
            @include('mentor-apply.strands', ['selected' => (array) old('strands', [])])
        </fieldset>
        <fieldset class="space-y-1">
            <legend class="text-sm font-bold text-nyakola-forest hc-ink">Cara masuk pertama kali <x-field-mark /></legend>
            <label class="flex items-center gap-2 min-h-11 text-sm text-nyakola-forest hc-ink"><input type="radio" name="access" value="link" x-model="access" class="w-4 h-4 accent-[#123F30]"> Kirim tautan atur kata sandi (berlaku 7 hari)</label>
            <label class="flex items-center gap-2 min-h-11 text-sm text-nyakola-forest hc-ink"><input type="radio" name="access" value="password" x-model="access" class="w-4 h-4 accent-[#123F30]"> Tulis kata sandi sementara</label>
        </fieldset>
        <div x-show="access === 'password'" x-cloak class="max-w-sm space-y-1">
            <label for="mentor-password" class="text-sm font-bold text-nyakola-forest hc-ink">Kata sandi sementara <x-field-mark /></label>
            <x-password-input id="mentor-password" name="password" autocomplete="new-password" minlength="8" x-bind:required="access === 'password'" x-bind:disabled="access !== 'password'" />
            <p class="text-xs text-nyakola-forest/65 hc-muted">Minimal 8 karakter. Sampaikan langsung kepada mentor; kata sandi tidak dikirim lewat email.</p>
        </div>
        <button type="submit" class="min-h-11 px-6 rounded-full nyakola-btn-secondary text-sm">Simpan mentor</button>
    </form>

    @if($invite = session('mentor_invite'))
        <div class="rounded-2xl bg-nyakola-paper border border-nyakola-fresh/40 p-5 space-y-2 hc-panel" role="status">
            @if($invite['sent'])
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink">Tautan atur kata sandi untuk <strong>{{ $invite['name'] }}</strong> sudah dikirim ke {{ $invite['email'] }}.</p>
            @else
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink"><strong>Kirim tautan ini kepada {{ $invite['name'] }}.</strong> Email belum aktif di server ini, jadi tautannya tidak terkirim otomatis. Tautan hanya tampil sekali di sini.</p>
                <div class="flex flex-col sm:flex-row gap-2" x-data="{ copied: false }">
                    <input x-ref="link" type="text" readonly value="{{ $invite['url'] }}" aria-label="Tautan atur kata sandi" @focus="$el.select()" class="nyakola-input flex-1 min-w-0 text-xs">
                    <button type="button" @click="$refs.link.select(); (navigator.clipboard ? navigator.clipboard.writeText($refs.link.value) : Promise.resolve(document.execCommand('copy'))).then(() => copied = true)" class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm shrink-0" x-text="copied ? '✓ Tersalin' : 'Salin tautan'">Salin tautan</button>
                </div>
            @endif
        </div>
    @endif
</div>

<div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-5 hc-panel">
    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Menunggu tinjauan <span class="text-nyakola-forest/50">· {{ $pendingApplications->count() + $pendingMentors->count() }}</span></h2>
    <div class="space-y-4">
        @foreach($pendingApplications as $app)
            @php $owner = $usersByEmail->get($app->email); @endphp
            <article class="p-5 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 space-y-4 hc-panel">
                <header class="space-y-0.5">
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $app->name }}</h3>
                    <p class="text-sm text-nyakola-forest/75 break-words hc-muted">{{ $app->email }} · {{ $app->institution }}</p>
                    <p class="text-xs text-nyakola-forest/65 hc-muted">{{ $app->strandLabels() }} · diajukan {{ $app->created_at->diffForHumans() }}</p>
                </header>
                <dl class="space-y-3 text-sm text-nyakola-forest leading-relaxed">
                    <div><dt class="font-bold hc-ink">Pengalaman mengajar</dt><dd class="whitespace-pre-line break-words hc-muted">{{ $app->experience }}</dd></div>
                    <div><dt class="font-bold hc-ink">Alasan bergabung</dt><dd class="whitespace-pre-line break-words hc-muted">{{ $app->reason }}</dd></div>
                    @if($app->portfolio_url)
                        <div><dt class="font-bold hc-ink">CV atau portofolio</dt><dd><a href="{{ $app->portfolio_url }}" target="_blank" rel="noopener noreferrer nofollow" class="font-bold text-nyakola-fresh underline underline-offset-4 break-all">{{ $app->portfolio_url }}</a></dd></div>
                    @endif
                </dl>
                @if($owner)
                    <p class="rounded-xl bg-nyakola-mint px-4 py-3 text-sm text-nyakola-forest leading-relaxed">{{ $owner->isStaff() ? 'Email ini sudah dipakai akun '.$owner->role.'. Lamaran tidak bisa disetujui.' : 'Email ini sudah dipakai akun siswa '.$owner->name.'. Bila disetujui, akun itu berubah menjadi akun mentor. Pastikan dulu pemiliknya memang pelamar ini.' }}</p>
                @endif
                <form method="POST" action="{{ route('admin.applications.approve', $app) }}" class="space-y-3">
                    @csrf
                    <label class="block space-y-1"><span class="text-sm font-bold text-nyakola-forest hc-ink">Catatan admin <x-field-mark optional /></span> <span class="text-xs text-nyakola-forest/60 hc-muted">Hanya untuk admin, tidak dikirim ke pelamar.</span>
                        <textarea name="admin_note" rows="2" maxlength="1000" class="nyakola-input"></textarea></label>
                    <div class="flex flex-wrap gap-2">
                        @unless($owner?->isStaff())<button class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">Setujui dan buat akun</button>@endunless
                        <button formaction="{{ route('admin.applications.reject', $app) }}" class="min-h-11 px-5 rounded-full bg-[#FCE6E2] text-nyakola-forest text-sm font-bold">Tolak</button>
                    </div>
                </form>
            </article>
        @endforeach

        {{-- Pengajuan lama dari formulir /daftar: akunnya sudah ada sebagai siswa. --}}
        @foreach($pendingMentors as $pmUser)
            <article class="p-5 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                <div>
                    <h3 class="font-bold text-nyakola-forest hc-ink">{{ $pmUser->name }}</h3>
                    <p class="text-sm text-nyakola-forest/75 break-words hc-muted">{{ $pmUser->email }}@if($pmUser->institution) · {{ $pmUser->institution }}@endif</p>
                    <p class="text-xs text-nyakola-forest/65 hc-muted">Pengajuan dari formulir pendaftaran lama. Akunnya sudah ada.</p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <form action="{{ route('admin.users.approve-mentor', $pmUser->id) }}" method="POST">@csrf<button class="min-h-11 px-5 rounded-full nyakola-btn-secondary text-sm">Setujui</button></form>
                    <form action="{{ route('admin.users.reject-mentor', $pmUser->id) }}" method="POST">@csrf<button class="min-h-11 px-5 rounded-full bg-[#FCE6E2] text-nyakola-forest text-sm font-bold">Tolak</button></form>
                </div>
            </article>
        @endforeach

        @if($pendingApplications->isEmpty() && $pendingMentors->isEmpty())
            <p class="text-sm text-nyakola-forest/75 hc-muted">Tidak ada lamaran yang menunggu.</p>
        @endif
    </div>
</div>

@if($reviewedApplications->isNotEmpty())
    <div class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-4 hc-panel">
        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Sudah ditinjau <span class="text-nyakola-forest/50">· {{ $reviewedApplications->count() }}</span></h2>
        <ul class="divide-y divide-nyakola-forest/10">
            @foreach($reviewedApplications as $app)
                <li class="py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <p class="font-semibold text-nyakola-forest hc-ink">{{ $app->name }}
                            <span class="ml-1 px-2.5 py-0.5 rounded-full text-xs font-bold text-nyakola-forest {{ $app->status === 'approved' ? 'bg-nyakola-mint' : 'bg-[#FCE6E2]' }}">{{ $app->status === 'rejected' ? 'Ditolak' : ($app->source === 'admin' ? 'Ditambahkan admin' : 'Disetujui') }}</span></p>
                        <p class="text-sm text-nyakola-forest/70 break-words hc-muted">{{ $app->email }} · {{ $app->institution }} · {{ $app->strandLabels() }}</p>
                        <p class="text-xs text-nyakola-forest/60 hc-muted">{{ $app->reviewed_at?->translatedFormat('d M Y') }}@if($app->reviewer) oleh {{ $app->reviewer->name }}@endif</p>
                        @if($app->admin_note)<p class="text-sm text-nyakola-forest/80 hc-ink">Catatan: {{ $app->admin_note }}</p>@endif
                    </div>
                    @if($app->status === 'rejected')
                        <form method="POST" action="{{ route('admin.applications.delete', $app) }}" @submit.prevent="openConfirm($event, 'Hapus data lamaran ini?', 'Isi lamaran yang ditolak dihapus permanen.')">@csrf @method('DELETE')<button class="min-h-11 px-4 rounded-full text-sm font-bold text-nyakola-forest hover:bg-[#FCE6E2] hc-ink">Hapus data</button></form>
                    @elseif($app->user && $app->user->isMentor() && in_array($app->user->email, $openInvites, true))
                        <form method="POST" action="{{ route('admin.mentors.invite', $app->user) }}" class="shrink-0">@csrf<button class="min-h-11 px-4 rounded-full border border-nyakola-forest/25 text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">Belum buat kata sandi · Buat tautan baru</button></form>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif

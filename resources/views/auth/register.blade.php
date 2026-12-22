@extends('layouts.app')

@section('content')
<div
    class="max-w-6xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-5"
    x-data="{
        step: 1,
        role: @js(old('role', 'student')),
        form: {
            name: @js(old('name', '')),
            email: @js(old('email', '')),
            institution: @js(old('institution', '')),
            password: '',
            password_confirmation: ''
        },
        stepErrors: {},
        validateStep1() {
            const errs = {};
            if (!this.form.name.trim()) errs.name = 'Nama lengkap wajib diisi.';
            if (!this.form.email.trim()) {
                errs.email = 'Alamat email wajib diisi.';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email.trim())) {
                errs.email = 'Format alamat email belum valid.';
            }
            if (!this.form.institution.trim()) errs.institution = 'Sekolah, kampus, atau komunitas wajib diisi.';
            if (!this.form.password || this.form.password.length < 6) errs.password = 'Kata sandi minimal 6 karakter.';
            if (!this.form.password_confirmation) {
                errs.password_confirmation = 'Konfirmasi kata sandi wajib diisi.';
            } else if (this.form.password !== this.form.password_confirmation) {
                errs.password_confirmation = 'Konfirmasi kata sandi tidak sama dengan kata sandi.';
            }
            this.stepErrors = errs;
            return Object.keys(errs).length === 0;
        },
        goStep2() {
            if (this.validateStep1()) {
                this.step = 2;
            } else if (typeof window.nyakolaToast === 'function') {
                window.nyakolaToast('Data Belum Lengkap', Object.values(this.stepErrors)[0], 'error');
            }
        },
        handleSubmit(event) {
            if (!this.validateStep1()) {
                event.preventDefault();
                this.step = 1;
                if (typeof window.nyakolaToast === 'function') {
                    window.nyakolaToast('Data Belum Lengkap', Object.values(this.stepErrors)[0], 'error');
                }
            }
        }
    }"
>
    <div>
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke Beranda</span>
        </a>
    </div>

    <div class="nyakola-book-spread rounded-[2rem] overflow-hidden grid grid-cols-1 lg:grid-cols-12 relative">
        {{-- Center Book Spine Shadow aligned precisely at the 5/12 (41.6667%) seam between Left & Right pages --}}
        <div class="hidden lg:block pointer-events-none absolute inset-y-0 lg:left-[41.6667%] -translate-x-1/2 w-10 nyakola-book-spine z-10"></div>

        {{-- LEFT PAGE: Story & Adaptive Philosophy Companion --}}
        <div class="lg:col-span-5 p-8 sm:p-11 bg-nyakola-forest text-nyakola-cream flex flex-col justify-between space-y-8">
            <div class="space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-3 py-1 rounded-full bg-white/10 text-nyakola-yellow text-[11px] font-bold uppercase tracking-wider">
                        <span x-text="step === 1 ? 'Lembar 01 • Identitas' : 'Lembar 02 • Kalibrasi Belajar'"></span>
                    </span>
                    <div class="nyakola-logo-pill px-2 py-1 rounded-lg bg-nyakola-cream inline-flex items-center">
                        <x-nyakola-art name="logo-mark" alt="Ikon NYAKOLA" class="w-5 h-5" />
                    </div>
                </div>

                <div class="w-28 h-28 rounded-3xl bg-nyakola-cream p-3 shadow-lg mx-auto lg:mx-0">
                    <img
                        :src="step === 1 ? @js(asset('images/nyakola/raka_ready.webp')) : @js(asset('images/nyakola/bara_ready.webp'))"
                        :alt="step === 1 ? 'Raka menyambutmu' : 'Bara mendampingi penyesuaian belajarmu'"
                        class="w-full h-full object-contain select-none"
                    >
                </div>

                <h1 class="font-display font-extrabold text-3xl text-white leading-tight" x-text="step === 1 ? 'Buka Lembaran Baru STEM-mu' : 'Sesuaikan Ritme & Cara Belajarmu'"></h1>
                <p class="text-sm text-nyakola-mint/85 leading-relaxed" x-text="step === 1 ? 'Gratis sepenuhnya tanpa iklan bagi pelajar, mahasiswa, dan pendidik di seluruh Nusantara.' : 'Tiga pertanyaan singkat ini membantu kami menyesuaikan panduan layar serta gaya bimbingan Sokrates Bara.'"></p>
            </div>

            <div class="space-y-3 pt-4 border-t border-nyakola-mint/15 text-xs text-nyakola-mint/80">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
                    <span>Tanpa pengotakan gaya belajar semu (bebas mitos VAK)</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
                    <span>Kalibrasi awal berbasis Zone of Proximal Development</span>
                </div>
                <div class="pt-2">
                    <a href="{{ route('login') }}" class="font-bold text-nyakola-yellow hover:underline">
                        ← Sudah punya akun? Kembali ke Halaman Masuk
                    </a>
                </div>
            </div>
        </div>

        {{-- RIGHT PAGE: Open Book Form Pages --}}
        <div class="lg:col-span-7 p-8 sm:p-11 bg-nyakola-paper hc-panel space-y-6">
            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <div
                x-show="Object.keys(stepErrors).length > 0"
                x-cloak
                class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold space-y-1"
            >
                <p class="font-bold">Mohon lengkapi data berikut sebelum melanjutkan:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    <template x-for="(msg, field) in stepErrors" :key="field">
                        <li x-text="msg"></li>
                    </template>
                </ul>
            </div>

            <form action="{{ route('register.submit') }}" method="POST" novalidate @submit="handleSubmit($event)" class="space-y-6">
                @csrf

                <div x-show="step === 1" class="space-y-5">
                    <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Data Diri &amp; Peran</h2>
                        <span x-show="role === 'student'" class="text-xs font-bold text-nyakola-fresh">Langkah 1 dari 2</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Nama Lengkap</label>
                            <input
                                type="text"
                                name="name"
                                x-model="form.name"
                                @input="delete stepErrors.name"
                                required
                                placeholder="Nama lengkapmu"
                                :class="stepErrors.name ? 'border-rose-500 ring-1 ring-rose-400' : 'border-nyakola-forest/15'"
                                class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                            >
                            <p x-show="stepErrors.name" x-cloak x-text="stepErrors.name" class="text-[11px] font-semibold text-rose-600"></p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Alamat Email</label>
                            <input
                                type="email"
                                name="email"
                                x-model="form.email"
                                @input="delete stepErrors.email"
                                required
                                placeholder="nama@email.com"
                                :class="stepErrors.email ? 'border-rose-500 ring-1 ring-rose-400' : 'border-nyakola-forest/15'"
                                class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                            >
                            <p x-show="stepErrors.email" x-cloak x-text="stepErrors.email" class="text-[11px] font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Sekolah / Kampus / Komunitas</label>
                            <input
                                type="text"
                                name="institution"
                                x-model="form.institution"
                                @input="delete stepErrors.institution"
                                required
                                placeholder="Contoh: SMKN 1 Majalengka / Polman"
                                :class="stepErrors.institution ? 'border-rose-500 ring-1 ring-rose-400' : 'border-nyakola-forest/15'"
                                class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                            >
                            <p x-show="stepErrors.institution" x-cloak x-text="stepErrors.institution" class="text-[11px] font-semibold text-rose-600"></p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Bergabung Sebagai</label>
                            <select name="role" x-model="role" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 text-sm font-semibold text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                                <option value="student">Pelajar / Mahasiswa</option>
                                <option value="mentor">Guru / Dosen Mentor</option>
                            </select>
                        </div>
                    </div>

                    <div x-show="role === 'mentor'" x-cloak class="p-3.5 rounded-2xl bg-nyakola-yellow/20 border border-nyakola-yellow/60 text-xs text-nyakola-forest leading-relaxed">
                        <strong>Catatan Verifikasi Mentor:</strong> Demi menjaga keamanan data kelas, pendaftaran peran Guru / Dosen Mentor akan ditinjau dan disetujui terlebih dahulu oleh Administrator. Sambil menunggu, akunmu langsung aktif untuk menjelajahi katalog STEM.
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Kata Sandi</label>
                            <input
                                type="password"
                                name="password"
                                x-model="form.password"
                                @input="delete stepErrors.password"
                                minlength="6"
                                required
                                placeholder="Minimal 6 karakter"
                                :class="stepErrors.password ? 'border-rose-500 ring-1 ring-rose-400' : 'border-nyakola-forest/15'"
                                class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                            >
                            <p x-show="stepErrors.password" x-cloak x-text="stepErrors.password" class="text-[11px] font-semibold text-rose-600"></p>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-nyakola-forest hc-ink">Konfirmasi Kata Sandi</label>
                            <input
                                type="password"
                                name="password_confirmation"
                                x-model="form.password_confirmation"
                                @input="delete stepErrors.password_confirmation"
                                minlength="6"
                                required
                                placeholder="Ulangi kata sandi"
                                :class="stepErrors.password_confirmation ? 'border-rose-500 ring-1 ring-rose-400' : 'border-nyakola-forest/15'"
                                class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/65 border text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                            >
                            <p x-show="stepErrors.password_confirmation" x-cloak x-text="stepErrors.password_confirmation" class="text-[11px] font-semibold text-rose-600"></p>
                        </div>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-4">
                        <button
                            type="button"
                            x-show="role === 'student'"
                            @click="goStep2()"
                            class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm"
                        >
                            Balik Halaman: Kalibrasi Belajar →
                        </button>

                        <button
                            type="submit"
                            x-show="role === 'mentor'"
                            x-cloak
                            class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm"
                        >
                            Ajukan Akun Mentor
                        </button>
                    </div>
                </div>

                <div x-show="step === 2" x-cloak class="space-y-5">
                    <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kalibrasi Awal Pelajar</h2>
                        <span class="text-xs font-bold text-nyakola-fresh">Langkah 2 dari 2</span>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">
                            1. Sejauh mana pengalamanmu memahami konsep STEM &amp; eksperimen fisik?
                        </label>
                        <div class="grid grid-cols-1 gap-2">
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="prior_exposure" value="pemula_murni" checked class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">Baru memulai dari dasar</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Aktifkan panduan langkah demi langkah &amp; perbanyak analogi keseharian.</span>
                                </div>
                            </label>
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="prior_exposure" value="pernah_teori" class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">Pernah mengenal teorinya di sekolah</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Fokus menjembatani rumus teori dengan grafik dan simulasi visual.</span>
                                </div>
                            </label>
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="prior_exposure" value="praktisi_vokasi" class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">Sudah terbiasa praktik teknik / vokasi</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Langsung dalami analisis efisiensi, kurva karakteristik, &amp; batas aman sistem.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">
                            2. Saat menemui perhitungan matematika/fisika, cara mana yang paling nyaman?
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="math_comfort" value="worked_example" checked class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs font-bold text-nyakola-forest hc-ink">Contoh bertahap dulu</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Bedah langkah hitungan perlahan sebelum mencoba sendiri.</span>
                                </div>
                            </label>
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="math_comfort" value="tantangan_rumus" class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs font-bold text-nyakola-forest hc-ink">Eksplorasi langsung</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Langsung uji variabel dan amati perubahan grafik.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs sm:text-sm font-bold text-nyakola-forest hc-ink">
                            3. Tujuan utamamu belajar di NYAKOLA saat ini?
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="learning_goal" value="konsep_dasar" checked class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs font-bold text-nyakola-forest hc-ink">Memperkuat pemahaman</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Memahami akar konsep, bukan sekadar menghafal.</span>
                                </div>
                            </label>
                            <label class="p-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                                <input type="radio" name="learning_goal" value="proyek_vokasi" class="mt-1 accent-nyakola-forest">
                                <div>
                                    <span class="block text-xs font-bold text-nyakola-forest hc-ink">Merancang proyek nyata</span>
                                    <span class="block text-[11px] text-nyakola-forest/70 hc-muted">Menerapkan sains STEM pada proyek masyarakat.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-nyakola-forest/10 flex items-center justify-between gap-4">
                        <button type="button" @click="step = 1" class="px-5 py-2.5 rounded-full text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                            ← Balik ke Halaman 1
                        </button>
                        <button type="submit" class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm">
                            Selesai dan Mulai Belajar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

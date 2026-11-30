@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-5 sm:px-8 py-14 lg:py-20" x-data="{ step: 1, role: @js(old('role', 'student')) }">
    <div class="nyakola-surface rounded-[2.25rem] p-8 sm:p-11 space-y-8">
        <div class="space-y-3">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
                <span>Pendaftaran Akun</span>
                <span x-show="role === 'student'" x-text="'Langkah ' + step + ' dari 2'"></span>
            </div>
            <h1 class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink" x-text="step === 1 ? 'Mulai Perjalanan Belajarmu' : 'Sesuaikan Cara Belajarmu'"></h1>
            <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted" x-text="step === 1 ? 'Gratis sepenuhnya untuk pelajar, mahasiswa, dan pendidik di seluruh Indonesia.' : 'Tiga pertanyaan singkat ini membantu kami menyesuaikan panduan layar dan cara Bara menjelaskan materi.'"></p>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-1">
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-6">
            @csrf

            <div x-show="step === 1" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama lengkapmu" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Sekolah / Kampus / Komunitas</label>
                        <input type="text" name="institution" value="{{ old('institution', 'Polman Bandung') }}" required class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Bergabung Sebagai</label>
                        <select name="role" x-model="role" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm font-semibold text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                            <option value="student">Pelajar / Mahasiswa</option>
                            <option value="mentor">Guru / Dosen Mentor</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Kata Sandi</label>
                        <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Konfirmasi Kata Sandi</label>
                        <input type="password" name="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between gap-4">
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-nyakola-forest/70 hover:text-nyakola-forest hc-muted">
                        Sudah punya akun? Masuk
                    </a>

                    <button
                        type="button"
                        x-show="role === 'student'"
                        @click="step = 2"
                        class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm"
                    >
                        Lanjut ke Penyesuaian Belajar
                    </button>

                    <button
                        type="submit"
                        x-show="role === 'mentor'"
                        class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm"
                        style="display: none;"
                    >
                        Buat Akun Mentor
                    </button>
                </div>
            </div>

            <div x-show="step === 2" class="space-y-6" style="display: none;">
                <div class="space-y-2.5">
                    <label class="block text-sm font-bold text-nyakola-forest hc-ink">
                        1. Apakah kamu pernah mempelajari atau merakit rangkaian panel surya sebelumnya?
                    </label>
                    <div class="grid grid-cols-1 gap-2.5">
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="prior_exposure" value="pemula_murni" checked class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Baru memulai dari dasar</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Nyalakan panduan layar langkah demi langkah dan perbanyak analogi keseharian.</span>
                            </div>
                        </label>
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="prior_exposure" value="pernah_teori" class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Pernah mengenal teorinya di kelas</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Fokus menjembatani rumus teori dengan grafik dan simulasi visual.</span>
                            </div>
                        </label>
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="prior_exposure" value="praktisi_vokasi" class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Sudah terbiasa praktik teknik atau vokasi</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Langsung dalami analisis parameter efisiensi, MPPT, dan batas aman sistem.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <label class="block text-sm font-bold text-nyakola-forest hc-ink">
                        2. Saat menemui perhitungan fisika, cara mana yang paling nyaman untukmu?
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="math_comfort" value="worked_example" checked class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Contoh bertahap dulu</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Lihat bedah hitungan langkah demi langkah sebelum mencoba sendiri.</span>
                            </div>
                        </label>
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="math_comfort" value="tantangan_rumus" class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Eksplorasi langsung</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Langsung menguji perubahan variabel dan membedah persamaannya.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <label class="block text-sm font-bold text-nyakola-forest hc-ink">
                        3. Apa tujuan utamamu belajar di NYAKOLA saat ini?
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="learning_goal" value="konsep_dasar" checked class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Memperkuat pemahaman</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Belajar tenang agar benar-benar mengerti, bukan sekadar menghafal.</span>
                            </div>
                        </label>
                        <label class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 flex items-start gap-3 cursor-pointer hover:bg-nyakola-mint/50 transition hc-panel">
                            <input type="radio" name="learning_goal" value="proyek_vokasi" class="mt-1 accent-nyakola-forest">
                            <div>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">Merancang proyek nyata</span>
                                <span class="block text-xs text-nyakola-forest/70 hc-muted">Menerapkan prinsip energi terbarukan pada proyek atau tugas akhir.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-nyakola-forest/10 flex items-center justify-between gap-4">
                    <button type="button" @click="step = 1" class="px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                        Kembali
                    </button>
                    <button type="submit" class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm">
                        Selesai dan Mulai Belajar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

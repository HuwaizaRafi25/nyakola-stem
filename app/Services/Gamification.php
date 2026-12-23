<?php

namespace App\Services;

use App\Models\LearningDay;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tetes, runtut, target harian, dan lencana.
 *
 * Prinsip (lihat AGENTS.md): yang dihargai adalah USAHA BELAJAR dan KEJUJURAN, bukan kecepatan atau skor.
 * - Tetes hanya lahir dari langkah belajar nyata dan setiap aksi hanya dihitung sekali (kunci unik).
 * - Runtut cukup satu langkah per hari; hari jeda (maks 2, didapat tiap 7 hari) menyelamatkan runtut.
 * - Target harian terpisah dari runtut: tidak tercapai pun runtut tetap aman.
 */
class Gamification
{
    public const MAX_FREEZES = 2;
    public const FREEZE_EVERY = 7;
    public const DAILY_GOALS = [20 => 'Santai', 40 => 'Biasa', 80 => 'Tekun'];

    /** Katalog lencana. Urutan = urutan tampil di profil. */
    public const BADGES = [
        'langkah-pertama' => ['Langkah pertama', 'Menyelesaikan langkah belajar pertamamu.', 'sprout'],
        'runtut-3' => ['Tiga hari beruntun', 'Belajar tiga hari berturut-turut.', 'drop'],
        'runtut-7' => ['Sepekan beruntun', 'Belajar tujuh hari berturut-turut.', 'drop'],
        'runtut-30' => ['Sebulan beruntun', 'Belajar tiga puluh hari berturut-turut.', 'drop'],
        'runtut-100' => ['Seratus hari', 'Belajar seratus hari berturut-turut.', 'drop'],
        'paham-pertama' => ['Paham pertama', 'Lulus evaluasi akhir satu modul.', 'leaf'],
        'tuntas-pertama' => ['Tuntas pertama', 'Lulus Ujian Ketuntasan pertamamu.', 'star'],
        'kokoh-pertama' => ['Kokoh pertama', 'Masih lulus saat diuji ulang beberapa hari kemudian.', 'stone'],
        'kokoh-3' => ['Tiga yang kokoh', 'Tiga modul tetap kokoh saat diuji ulang.', 'stone'],
        'penjelajah-lab' => ['Penjelajah lab', 'Menyelesaikan sepuluh misi mandiri di studio.', 'flask'],
        'jujur-pada-diri' => ['Jujur pada diri', 'Rasa yakinmu cocok dengan kenyataan pada minimal 80% dari 30 jawaban terakhir.', 'scale'],
        'berani-meralat' => ['Berani meralat', 'Lulus ujian setelah sebelumnya keliru dengan sangat yakin.', 'turn'],
        'penolong' => ['Penolong', 'Jawabanmu di Balai Karsa dipilih sebagai jawaban terbaik.', 'hand'],
        'teman-belajar' => ['Teman belajar', 'Hadir di tiga sesi Ruang Bersama.', 'people'],
    ];

    public function today(): string
    {
        return now()->toDateString();
    }

    /**
     * Beri tetes untuk satu aksi. Idempoten: kunci yang sama tidak pernah dihitung dua kali.
     * Mengembalikan jumlah tetes yang benar-benar ditambahkan (0 bila sudah pernah).
     */
    public function award(User $user, string $key, int $amount, string $reason, string $label): int
    {
        if (! $user->isStudent() || $amount <= 0) {
            return 0;
        }

        $day = $this->today();
        if (TetesEvent::where('user_id', $user->id)->where('key', $key)->exists()) {
            return 0;
        }

        try {
            TetesEvent::create([
                'user_id' => $user->id, 'key' => $key, 'amount' => $amount,
                'reason' => $reason, 'label' => $label, 'day' => $day, 'created_at' => now(),
            ]);
        } catch (QueryException) {
            return 0; // kunci sudah ada
        }

        $user->increment('tetes_total', $amount);
        $row = LearningDay::firstOrCreate(['user_id' => $user->id, 'day' => $day]);
        $row->increment('actions');
        $row->increment('tetes', $amount);

        $this->touchStreak($user, $day);
        $this->grant($user, 'langkah-pertama');

        return $amount;
    }

    /** Perbarui runtut ketika ada aktivitas pada $day. */
    private function touchStreak(User $user, string $day): void
    {
        $user->refresh();
        $last = $user->streak_last_day;
        if ($last === $day) {
            return;
        }

        $current = (int) $user->streak_current;
        $freezes = (int) $user->streak_freezes;

        if ($last === null) {
            $current = 1;
        } else {
            $gap = (int) Carbon::parse($last)->diffInDays(Carbon::parse($day));
            if ($gap <= 1) {
                $current++;
            } elseif ($gap - 1 <= $freezes) {
                // Hari yang terlewat ditutup hari jeda; catat agar terlihat di kalender.
                for ($i = 1; $i < $gap; $i++) {
                    $missed = Carbon::parse($last)->addDays($i)->toDateString();
                    TetesEvent::firstOrCreate(
                        ['user_id' => $user->id, 'key' => 'jeda:'.$missed],
                        ['amount' => 0, 'reason' => 'jeda', 'label' => 'Hari jeda menjaga runtutmu', 'day' => $missed, 'created_at' => now()]
                    );
                }
                $freezes -= $gap - 1;
                $current++;
            } else {
                $current = 1;
            }
        }

        if ($current > 0 && $current % self::FREEZE_EVERY === 0 && $freezes < self::MAX_FREEZES) {
            $freezes++;
        }

        $user->forceFill([
            'streak_current' => $current,
            'streak_longest' => max((int) $user->streak_longest, $current),
            'streak_last_day' => $day,
            'streak_freezes' => $freezes,
        ])->save();

        foreach ([3, 7, 30, 100] as $n) {
            if ($current >= $n) {
                $this->grant($user, 'runtut-'.$n);
            }
        }
    }

    /**
     * Keadaan runtut untuk ditampilkan, tanpa mengubah data.
     *
     * @return array{current:int, longest:int, freezes:int, today_done:bool, at_risk:bool, protected:int, broken:bool}
     */
    public function streak(User $user): array
    {
        $today = $this->today();
        $last = $user->streak_last_day;
        $current = (int) $user->streak_current;
        $freezes = (int) $user->streak_freezes;
        $protected = 0;
        $broken = false;

        if ($last === null) {
            $current = 0;
        } elseif ($last !== $today) {
            $missed = (int) Carbon::parse($last)->diffInDays(Carbon::parse($today)) - 1; // hari kosong sebelum hari ini
            if ($missed > $freezes) {
                $broken = $current > 0;
                $current = 0;
            } else {
                $protected = $missed;
            }
        }

        return [
            'current' => $current,
            'longest' => (int) $user->streak_longest,
            'freezes' => $freezes,
            'today_done' => $last === $today,
            'at_risk' => $current > 0 && $last !== $today,
            'protected' => $protected,
            'broken' => $broken,
        ];
    }

    public function tetesOn(User $user, string $day): int
    {
        return (int) LearningDay::where('user_id', $user->id)->where('day', $day)->value('tetes');
    }

    /** Tetes pekan ini (Senin–Minggu). */
    public function weekTetes(User $user): int
    {
        [$from, $to] = $this->weekRange();

        return (int) TetesEvent::where('user_id', $user->id)->whereBetween('day', [$from, $to])->sum('amount');
    }

    /** @return array{0:string,1:string} */
    public function weekRange(?Carbon $at = null): array
    {
        $start = ($at ?? now())->copy()->startOfWeek(Carbon::MONDAY);

        return [$start->toDateString(), $start->copy()->addDays(6)->toDateString()];
    }

    /**
     * Kalender aktivitas (untuk profil & pendamping): day => ['tetes' => n, 'jeda' => bool].
     *
     * @return array<string, array{tetes:int, jeda:bool}>
     */
    public function calendar(User $user, int $days = 84): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $tetes = LearningDay::where('user_id', $user->id)->where('day', '>=', $from)->pluck('tetes', 'day')->all();
        $jeda = TetesEvent::where('user_id', $user->id)->where('reason', 'jeda')->where('day', '>=', $from)->pluck('day')->all();

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $out[$d] = ['tetes' => (int) ($tetes[$d] ?? 0), 'jeda' => in_array($d, $jeda, true)];
        }

        return $out;
    }

    /** Riwayat tetes terbaru (untuk profil). */
    public function recent(User $user, int $limit = 8): Collection
    {
        return TetesEvent::where('user_id', $user->id)->where('amount', '>', 0)->latest('id')->take($limit)->get();
    }

    /**
     * Papan Pekan: peringkat USAHA pekan ini di antara pelajar sekelas (atau satu sekolah).
     *
     * @return array{rows:Collection, me:?array, scope:string, label:string, week:array}
     */
    public function board(User $viewer, string $scope = 'kelas', int $limit = 20): array
    {
        [$from, $to] = $this->weekRange();

        $query = User::query()
            ->where('role', 'student')
            ->where('leaderboard_visible', true)
            ->whereNotNull('onboarded_at');

        if ($scope === 'sekolah' && $viewer->institution) {
            $query->where('institution', $viewer->institution);
            $label = $viewer->institution;
        } else {
            $scope = 'kelas';
            $query->where('grade', $viewer->grade);
            $label = 'Pelajar kelas '.($viewer->grade ?: '-');
        }

        $sums = TetesEvent::select('user_id', DB::raw('SUM(amount) as total'))
            ->whereBetween('day', [$from, $to])
            ->groupBy('user_id');

        $ranked = $query->joinSub($sums, 'w', 'w.user_id', '=', 'users.id')
            ->where('w.total', '>', 0)
            ->orderByDesc('w.total')->orderBy('users.id')
            ->get(['users.*', 'w.total as week_tetes'])
            ->values()
            ->map(fn (User $u, int $i) => ['rank' => $i + 1, 'user' => $u, 'tetes' => (int) $u->week_tetes]);

        $mine = $ranked->firstWhere(fn ($r) => $r['user']->id === $viewer->id);
        $me = null;
        if ($mine) {
            $above = $ranked->firstWhere('rank', $mine['rank'] - 1);
            $me = $mine + ['gap' => $above ? $above['tetes'] - $mine['tetes'] + 1 : 0];
        }

        return [
            'rows' => $ranked->take($limit),
            'me' => $me,
            'total' => $ranked->count(),
            'scope' => $scope,
            'label' => $label,
            'week' => [$from, $to],
        ];
    }

    /** Beri lencana bila belum punya. Mengembalikan true bila baru diberikan. */
    public function grant(User $user, string $badge): bool
    {
        if (! isset(self::BADGES[$badge]) || ! $user->isStudent()) {
            return false;
        }

        $badgeRow = UserBadge::firstOrCreate(['user_id' => $user->id, 'badge' => $badge], ['awarded_at' => now(), 'seen' => false]);

        return $badgeRow->wasRecentlyCreated;
    }

    /** @return Collection<int, array{key:string,name:string,desc:string,icon:string,earned:?Carbon}> */
    public function badges(User $user): Collection
    {
        $earned = UserBadge::where('user_id', $user->id)->pluck('awarded_at', 'badge');

        return collect(self::BADGES)->map(fn ($b, $key) => [
            'key' => $key, 'name' => $b[0], 'desc' => $b[1], 'icon' => $b[2],
            'earned' => isset($earned[$key]) ? Carbon::parse($earned[$key]) : null,
        ])->values();
    }

    /** Lencana baru yang belum dilihat; ditandai terlihat setelah diambil. */
    public function takeUnseen(User $user): Collection
    {
        $rows = UserBadge::where('user_id', $user->id)->where('seen', false)->get();
        if ($rows->isNotEmpty()) {
            UserBadge::whereIn('id', $rows->pluck('id'))->update(['seen' => true]);
        }

        return $rows->map(fn ($r) => ['key' => $r->badge, 'name' => self::BADGES[$r->badge][0] ?? $r->badge, 'desc' => self::BADGES[$r->badge][1] ?? '', 'icon' => self::BADGES[$r->badge][2] ?? 'leaf']);
    }
}

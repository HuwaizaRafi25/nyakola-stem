<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\NyakolaSystemService;
use App\Support\Curriculum;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Tiga pertanyaan pertama: kelas berapa, rumpun mana yang ingin dikuatkan, berapa hari seminggu.
 * Jawabannya dipakai untuk menyarankan modul pertama dan target pekanan, dan bisa diubah kapan saja.
 */
class OnboardingController extends Controller
{
    public function show(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $available = Module::where('status', 'published')
            ->whereNotNull('grade')
            ->selectRaw('grade, strand, count(*) as n')
            ->groupBy('grade', 'strand')
            ->get()
            ->groupBy('grade')
            ->map(fn ($rows) => $rows->pluck('n', 'strand'));

        return view('onboarding.show', [
            'user' => $user,
            'available' => $available,
            'strands' => Curriculum::STRANDS,
            'grades' => Curriculum::GRADES,
            'title' => 'Titik Mulai · NYAKOLA',
        ]);
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'grade' => ['required', Rule::in(array_keys(Curriculum::GRADES))],
            'focus_strand' => ['required', Rule::in(array_keys(Curriculum::STRANDS))],
            'weekly_target_days' => ['required', 'integer', 'between:2,6'],
        ], [
            'grade.required' => 'Pilih kelasmu dulu.',
            'focus_strand.required' => 'Pilih satu rumpun yang ingin kamu kuatkan.',
            'weekly_target_days.required' => 'Pilih berapa hari dalam sepekan kamu ingin belajar.',
        ]);

        $first = $user->onboarded_at === null;

        $user->update([
            'grade' => (int) $data['grade'],
            'focus_strand' => $data['focus_strand'],
            'weekly_target_days' => (int) $data['weekly_target_days'],
            'onboarded_at' => $user->onboarded_at ?? now(),
        ]);

        NyakolaSystemService::logActivity(
            $user,
            'student.onboarded',
            "{$user->name} menetapkan titik mulai: Kelas {$data['grade']}, ".Curriculum::strandLabel($data['focus_strand']).'.',
            'User',
            $user->id
        );

        return redirect()->route('dashboard')->with('status', $first
            ? 'Titik mulaimu sudah tersimpan. Langkah pertamamu ada di kartu hijau di bawah.'
            : 'Titik mulaimu sudah diperbarui.');
    }
}

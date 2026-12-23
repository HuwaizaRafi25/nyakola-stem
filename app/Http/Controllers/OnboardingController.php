<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\Gamification;
use App\Services\NyakolaSystemService;
use App\Support\Curriculum;
use App\Support\LearnerProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Perkenalan lima langkah. Setiap jawaban punya pemakaian nyata (lihat LearnerProfile):
 * jenjang & rumpun → modul pertama; tujuan → urutan modul; rasa percaya diri → mode pelan;
 * penghambat → bantuan yang ditampilkan di dasbor & modul; waktu harian → target tetes.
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
            'goals' => LearnerProfile::GOALS,
            'obstacles' => LearnerProfile::OBSTACLES,
            'schools' => LearnerProfile::SCHOOLS,
            'paces' => LearnerProfile::DAILY,
            'title' => 'Kenalan dulu · NYAKOLA',
        ]);
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'grade' => ['required', Rule::in(array_keys(Curriculum::GRADES))],
            'school' => ['required', Rule::in(array_keys(LearnerProfile::SCHOOLS))],
            'goal' => ['required', Rule::in(array_keys(LearnerProfile::GOALS))],
            'confidence' => ['required', 'array'],
            'confidence.*' => ['required', Rule::in(['bingung', 'lumayan', 'yakin'])],
            'focus_strand' => ['required', Rule::in(array_keys(Curriculum::STRANDS))],
            'obstacles' => ['nullable', 'array', 'max:2'],
            'obstacles.*' => [Rule::in(array_keys(LearnerProfile::OBSTACLES))],
            'daily_goal' => ['required', Rule::in(array_keys(Gamification::DAILY_GOALS))],
        ], [
            'grade.required' => 'Pilih kelasmu dulu.',
            'goal.required' => 'Pilih satu tujuan.',
            'focus_strand.required' => 'Pilih satu rumpun yang ingin kamu kuatkan duluan.',
            'obstacles.max' => 'Pilih paling banyak dua.',
            'daily_goal.required' => 'Pilih berapa lama kamu bisa belajar sehari.',
        ]);

        $first = $user->onboarded_at === null;
        $obstacles = array_values($data['obstacles'] ?? []);
        $confidence = array_intersect_key($data['confidence'], Curriculum::STRANDS);

        $user->update([
            'grade' => (int) $data['grade'],
            'focus_strand' => $data['focus_strand'],
            'daily_goal' => (int) $data['daily_goal'],
            'learner_profile_json' => [
                'school' => $data['school'],
                'goal' => $data['goal'],
                'confidence' => $confidence,
                'obstacles' => $obstacles,
                'updated' => now()->toDateString(),
            ],
            // Yang takut dinilai tidak langsung ditampilkan di Papan Pekan; bisa diubah di profil.
            'leaderboard_visible' => $first ? ! in_array('takut_salah', $obstacles, true) : $user->leaderboard_visible,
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
            ? 'Rencana belajarmu siap. Langkah pertamamu ada di kartu hijau.'
            : 'Rencana belajarmu diperbarui.');
    }
}

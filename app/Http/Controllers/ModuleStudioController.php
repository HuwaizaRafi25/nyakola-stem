<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\BankImporter;
use App\Services\ExtraMaterial;
use App\Services\ModuleReadiness;
use App\Services\ModuleRevision;
use App\Services\NyakolaSystemService;
use App\Services\PackageImporter;
use App\Services\PackageInspector;
use App\Services\QuestionGenerator;
use App\Support\Curriculum;
use App\Support\ModulePrompt;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Studio Modul: satu tempat bagi mentor untuk membawa modul dari kode kurikulum sampai siap terbit.
 * Urutannya selalu sama: identitas → paket interaktif → bank soal → pratinjau → ajukan tinjauan.
 */
class ModuleStudioController extends Controller
{
    private const DEFAULT_MINUTES = 90;

    public function __construct(
        private ModuleReadiness $readiness,
        private PackageInspector $inspector,
        private PackageImporter $importer,
        private QuestionGenerator $generator,
        private ExtraMaterial $extra,
        private BankImporter $bankImporter,
        private ModuleRevision $revisions,
    ) {}

    /** Pilih slot kurikulum yang akan disusun. */
    public function create(Request $request)
    {
        $slots = Module::where('status', 'coming_soon')->whereNull('author_id')
            ->whereNotIn('code', array_keys(CurriculumSeeder::RESERVED))
            ->whereNotNull('grade')->orderBy('grade')->orderBy('code')
            ->get(['id', 'code', 'title', 'grade', 'strand', 'roadmap_votes', 'author_id', 'simulation_config_json'])
            ->filter->neverOwned()->values();

        return view('mentor.studio-create', [
            'slots' => $slots,
            'nextCodes' => Curriculum::nextCodes(),
            'preselect' => (string) $request->query('kode', ''),
            'title' => 'Susun modul baru · Studio Modul',
        ]);
    }

    /** Berkas pendukung: modul acuan dan contoh materi pendalaman. Prompt disalin dari Langkah 2, terisi dari identitas modul. */
    public function kit(string $file)
    {
        $kit = [
            'referensi-hukum-newton' => ['resources/nyakola-sains-10/hukum-newton.html', 'text/html; charset=UTF-8', 'NYAKOLA_Referensi_Hukum_Newton.html'],
            'contoh-materi-pendalaman' => ['resources/nyakola-sains-10/extra/hukum-newton.json', 'application/json', 'NYAKOLA_Contoh_Materi_Pendalaman_Hukum_Newton.json'],
        ][$file] ?? abort(404);
        $path = base_path($kit[0]);
        abort_unless(is_file($path), 404);

        $name = $kit[2] ?? basename($kit[0]);

        return response()->download($path, $name, ['Content-Type' => $kit[1]]);
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->input('mode') === 'luar') {
            return $this->storeOutsideMap($request, $user);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[STEMstem](1[0-2])-\d{2}$/'],
            // Slot di peta sudah punya judul, jadi judul boleh kosong.
            'title' => ['nullable', 'string', 'min:3', 'max:160'],
        ], [
            'code.required' => 'Pilih satu slot di peta.',
            'title.min' => 'Judul modul minimal 3 karakter.',
            'code.regex' => 'Kode mengikuti pola rumpun + kelas + urutan, mis. S10-05 atau M11-02.',
        ]);
        $code = strtoupper($data['code']);
        [$strand, $grade] = Curriculum::parseCode($code);

        // Berlaku juga bila baris slotnya belum ada, dan juga untuk admin: modul resmi masuk lewat repo, bukan Studio Modul.
        if (isset(CurriculumSeeder::RESERVED[$code])) {
            return back()->withInput()->withErrors(['code' => "Slot {$code} dicadangkan untuk modul resmi NYAKOLA. Pilih slot lain."]);
        }

        $existing = Module::where('code', $code)->first();
        if ($existing && ! ($existing->status === 'coming_soon' && $existing->neverOwned())) {
            return back()->withInput()->withErrors(['code' => "Kode {$code} sudah dipakai modul \"{$existing->title}\". Pilih slot lain atau hubungi admin."]);
        }

        $data['title'] = trim((string) ($data['title'] ?? '')) ?: (string) $existing?->title;
        if ($data['title'] === '') {
            return back()->withInput()->withErrors(['title' => 'Tulis judul modulnya.']);
        }

        $attributes = $this->draftAttributes($user, $data['title'], $strand, $grade);
        if ($existing) {
            $existing->update($attributes);
            $module = $existing;
        } else {
            $module = $this->createDraft($attributes, $code);
        }

        return $this->draftStarted($user, $module);
    }

    /** Modul di luar peta: mentor memilih kelas dan rumpun, kodenya ditetapkan server. */
    private function storeOutsideMap(Request $request, User $user)
    {
        $data = $request->validate([
            'grade' => ['required', Rule::in(array_keys(Curriculum::GRADES))],
            'strand' => ['required', Rule::in(array_keys(Curriculum::STRANDS))],
            'title' => ['required', 'string', 'min:3', 'max:160'],
        ], [
            'grade.*' => 'Pilih kelas 10, 11, atau 12.',
            'strand.*' => 'Pilih rumpun modulnya.',
            'title.required' => 'Tulis judul modulnya.',
            'title.min' => 'Judul modul minimal 3 karakter.',
            'title.max' => 'Judul modul maksimal 160 karakter.',
        ]);
        $grade = (int) $data['grade'];

        // Dikunci supaya dua mentor yang mengirim bersamaan tidak mendapat kode yang sama.
        $module = Cache::lock("kode-modul:{$data['strand']}:{$grade}", 10)->block(10, function () use ($user, $data, $grade): ?Module {
            $code = Curriculum::nextCode($data['strand'], $grade);

            return $code ? $this->createDraft($this->draftAttributes($user, trim($data['title']), $data['strand'], $grade), $code) : null;
        });
        if (! $module) {
            return back()->withInput()->withErrors(['grade' => 'Nomor urut untuk kelas dan rumpun ini sudah habis. Pilih kelas atau rumpun lain, atau hubungi admin.']);
        }

        return $this->draftStarted($user, $module);
    }

    private function draftAttributes(User $user, string $title, string $strand, int $grade): array
    {
        return [
            'author_id' => $user->id,
            'title' => $title,
            'grade' => $grade,
            'strand' => $strand,
            'category' => Curriculum::strandLabel($strand),
            'status' => 'draft',
            'delivery' => 'package',
            'engine_type' => 'interactive_diagram',
        ];
    }

    private function createDraft(array $attributes, string $code): Module
    {
        return Module::create($attributes + [
            'code' => $code,
            'slug' => Str::slug($attributes['title']).'-'.strtolower(Str::random(4)),
            'subtitle' => '',
            'summary' => '',
        ]);
    }

    private function draftStarted(User $user, Module $module)
    {
        NyakolaSystemService::logActivity($user, 'module.studio_started', "{$user->name} mulai menyusun modul {$module->code} ({$module->title}).", 'Module', $module->id);

        return redirect()->route('mentor.studio.show', $module)->with('status', "Modul {$module->code} dibuat sebagai draf. Lengkapi langkah-langkah di bawah ini.");
    }

    public function show(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);

        $status = $request->query('soal', 'semua');
        $items = QuestionItem::where('module_id', $module->id)
            ->where(fn ($q) => $q->whereNull('external_id')->orWhere('external_id', 'not like', ModuleRevision::RETIRED.'%'))
            ->when($status === 'tinjau', fn ($q) => $q->where('review_status', 'unreviewed'))
            ->when($status === 'aktif', fn ($q) => $q->where('review_status', 'verified'))
            ->orderByRaw("case when review_status = 'unreviewed' then 0 else 1 end")
            ->orderBy('topic_index')->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('mentor.studio', [
            'module' => $module->load('author:id,name'),
            'check' => $this->readiness->check($module),
            'items' => $items,
            'filter' => $status,
            'aiAvailable' => $this->generator->available(),
            'uploadReport' => session('upload_report'),
            'extraReport' => session('extra_report'),
            'extraStatus' => $this->extra->status($module),
            'extraWritable' => $this->extra->writable($module),
            'editBlock' => $module->editBlock($request->user()),
            'revision' => $module->revision(),
            'changes' => $module->isRevision() && $module->revisionTarget() ? $this->revisions->diff($module) : null,
            'mentors' => $request->user()->isAdmin() ? User::where('role', 'mentor')->orderBy('name')->get(['id', 'name', 'institution']) : collect(),
            'aiReport' => session('ai_report'),
            // Draf yang sedang diubah: formulir soal terbuka dengan isinya.
            'editing' => QuestionItem::where('module_id', $module->id)->where('review_status', 'unreviewed')->find((int) $request->query('ubah')),
            'prompt' => ModulePrompt::for($module),
            'submitFailed' => (bool) session('submit_failed'),
            'title' => $module->curriculumCode().' · Studio Modul',
        ]);
    }

    public function updateIdentity(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:220'],
            'mystery_hook' => ['nullable', 'string', 'max:400'],
            'summary' => ['nullable', 'string', 'max:1200'],
            'goals' => ['array', 'max:5'],
            'goals.*' => ['nullable', 'string', 'max:220'],
            'estimated_minutes' => ['nullable', 'integer', 'between:20,600'],
            'illustration' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Support\ModuleArt::SCENES))],
        ]);

        $module->update([
            'title' => $data['title'],
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'mystery_hook' => $data['mystery_hook'] ?? null,
            'summary' => (string) ($data['summary'] ?? ''),
            'learning_goals_json' => array_values(array_filter(array_map('trim', $data['goals'] ?? []))),
            'estimated_minutes' => $data['estimated_minutes'] ?? self::DEFAULT_MINUTES,
            'illustration' => $data['illustration'] ?? null,
        ]);

        // Tombol "Simpan & kembali ke Ruang mentor" mengirim formulir yang sama, jadi perubahan yang belum disimpan ikut tersimpan.
        if ($request->input('after') === 'dashboard') {
            return redirect()->route('mentor.dashboard')->with('status', "Draf {$module->code} tersimpan. Lanjutkan kapan saja dari Ruang mentor.");
        }

        $identity = collect($this->readiness->check($module)['checks'])->firstWhere('key', 'identity');

        return $identity['ok']
            ? redirect()->to(route('mentor.studio.show', $module).'#langkah-2')->with('status', 'Identitas tersimpan. Prompt di Langkah 2 sudah siap disalin.')
            : redirect()->to(route('mentor.studio.show', $module).'#langkah-1')->with('status', 'Draf tersimpan. '.$identity['detail']);
    }

    public function uploadPackage(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);

        $request->validate([
            'package' => ['required', 'file', 'max:20480', 'extensions:html,htm'],
        ], [
            'package.extensions' => 'Unggah satu berkas modul berakhiran .html yang kamu dapat dari chat AI.',
            'package.max' => 'Ukuran paket maksimal 20 MB.',
        ]);

        $html = (string) file_get_contents($request->file('package')->getRealPath());
        $report = $this->inspector->inspect($html);
        $summary = ['ok' => $report['ok'], 'errors' => $report['errors'], 'warnings' => $report['warnings'], 'counts' => $report['counts'] ?? [], 'title' => $report['title'] ?? null];

        if (! $report['ok']) {
            return redirect()->to(route('mentor.studio.show', $module).'#langkah-2')
                ->with('upload_report', $summary)
                ->with('status', 'Paket belum bisa dipakai. Perbaiki masalah yang tercantum lalu unggah ulang.');
        }

        // Jalur yang sama dipakai importer dan player: storage/app/modules/{slug}/index.html.
        $packagePath = 'storage:modules/'.$module->slug.'/index.html';
        $absolute = $this->importer->absolutePath($packagePath);
        File::ensureDirectoryExists(dirname($absolute));
        File::put($absolute, $html);
        $this->importer->import($module, $packagePath);

        NyakolaSystemService::logActivity($request->user(), 'module.package_uploaded', "Paket modul {$module->code} diunggah (".count($report['questions']).' soal terbaca).', 'Module', $module->id);

        return redirect()->to(route('mentor.studio.show', $module).'#langkah-2')
            ->with('upload_report', $summary)
            ->with('status', 'Paket diterima. Topik dan soal dari paket sudah masuk bank soal.');
    }

    /** Materi pendalaman: bacaan lanjutan, contoh soal berlangkah, dan kaitan sehari-hari per topik. */
    public function uploadExtra(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);
        $back = route('mentor.studio.show', $module).'#materi-pendalaman';

        if (! $this->extra->writable($module) || count((array) $module->topics_json) === 0) {
            return redirect()->to($back)->with('status', 'Unggah paket interaktif dulu. Materi pendalaman mengikuti urutan topik di paket.');
        }

        $request->validate([
            'extra' => ['required', 'file', 'max:'.(ExtraMaterial::MAX_BYTES / 1024), 'extensions:json'],
        ], [
            'extra.extensions' => 'Unggah satu berkas .json.',
            'extra.max' => 'Ukuran materi pendalaman maksimal 512 KB.',
        ]);

        $report = $this->extra->validate((string) file_get_contents($request->file('extra')->getRealPath()), count((array) $module->topics_json));
        if ($report['ok']) {
            $this->extra->store($module, $report['data']);
            NyakolaSystemService::logActivity($request->user(), 'module.extra_uploaded', "Materi pendalaman modul {$module->code} diunggah.", 'Module', $module->id);
        }

        return redirect()->to($back)
            ->with('extra_report', ['ok' => $report['ok'], 'errors' => $report['errors'], 'warnings' => $report['warnings']])
            ->with('status', $report['ok'] ? 'Materi pendalaman tersimpan. Lihat hasilnya lewat pratinjau.' : 'Materi pendalaman belum bisa dipakai. Perbaiki masalah yang tercantum lalu unggah ulang.');
    }

    /** Impor soal dari berkas JSON berformat bank soal NYAKOLA. Dipakai tim; tidak ada tombolnya di Studio Modul. */
    public function importQuestions(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);
        $back = route('mentor.studio.show', $module).'#langkah-3';

        if (count((array) $module->topics_json) === 0) {
            return redirect()->to($back)->with('status', 'Unggah paket interaktif dulu. Indeks topik soal mengikuti urutan topik di paket.');
        }

        $request->validate([
            'bank' => ['required', 'file', 'max:2048', 'extensions:json'],
        ], [
            'bank.extensions' => 'Unggah satu berkas .json berformat bank soal.',
            'bank.max' => 'Ukuran berkas soal maksimal 2 MB.',
        ]);

        $result = $this->bankImporter->importForMentor($module, (string) file_get_contents($request->file('bank')->getRealPath()), $request->user()->id);
        if ($result['ok']) {
            NyakolaSystemService::logActivity($request->user(), 'module.bank_imported', "{$result['created']} soal baru dan {$result['updated']} soal diperbarui di modul {$module->code}.", 'Module', $module->id);
        }

        return redirect()->to($back)
            ->with('import_report', $result)
            ->with('status', $result['ok']
                ? $result['created'].' soal baru masuk bank'.($result['updated'] ? ', '.$result['updated'].' soal yang sudah ada diperbarui' : '').'.'
                : 'Belum ada soal yang diimpor. Perbaiki masalah yang tercantum lalu unggah ulang.');
    }

    /** Meminta draf soal ke Gemini. Hasilnya selalu "Perlu ditinjau". */
    public function draftQuestions(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);
        $data = $request->validateWithBag('draft', [
            'count' => ['required', 'in:5,10'],
            'draft_topic' => ['nullable', 'integer', 'min:0', 'max:'.(PackageInspector::TOPIC_COUNT - 1)],
            'draft_level' => ['required', 'in:dasar,hots'],
            'draft_type' => ['required', Rule::in(['campuran', ...QuestionItem::TYPES])],
        ]);

        // Menyusun 10 soal bisa lebih lama dari batas waktu bawaan PHP. Jangan menurunkan batas CLI yang tidak terbatas.
        if (PHP_SAPI !== 'cli' && function_exists('set_time_limit')) {
            set_time_limit(90);
        }
        $count = (int) $data['count'];
        $result = $this->generator->draft($module, isset($data['draft_topic']) ? (int) $data['draft_topic'] : null, $data['draft_level'], $data['draft_type'], $count, $request->user());
        if ($result['status'] === 'ok') {
            NyakolaSystemService::logActivity($request->user(), 'module.questions_drafted', "{$result['saved']} draf soal AI dibuat di modul {$module->code}.", 'Module', $module->id);
        }

        $message = match ($result['status']) {
            'ok' => $result['saved'].' draf soal masuk dengan status Perlu ditinjau. Periksa kunci, angka, dan pembahasannya sebelum menyetujui.'
                .($result['saved'] < $count ? ' '.($count - $result['saved']).' soal lain tidak disimpan karena belum memenuhi standar.' : ''),
            'unavailable' => 'Bantuan AI belum aktif di server ini. Kamu tetap bisa memakai "+ Tambah soal".',
            default => 'AI belum berhasil menyusun soal, mungkin sedang sibuk atau kuotanya habis. Coba lagi beberapa menit lagi, atau pakai "+ Tambah soal".',
        };

        return redirect()->to(route('mentor.studio.show', [$module] + ($result['status'] === 'ok' ? ['soal' => 'tinjau'] : [])).'#langkah-3')
            ->with('ai_report', ['ok' => $result['status'] === 'ok', 'message' => $message]);
    }

    public function storeQuestion(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);
        $attributes = $this->questionAttributes($request);

        QuestionItem::create($attributes + [
            'module_id' => $module->id,
            'external_id' => 'M-'.strtoupper(Str::random(10)),
            'origin_phase' => 'ujian',
            'source' => 'mentor',
            'review_status' => 'verified',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->to(route('mentor.studio.show', $module).'#langkah-3')->with('status', 'Soal ditambahkan ke bank dan langsung dapat dipakai di ujian.');
    }

    /** Memperbaiki soal yang masih menunggu tinjauan. Soal terverifikasi tidak diubah, karena mungkin sudah dijawab siswa. */
    public function updateQuestion(Request $request, Module $module, QuestionItem $item)
    {
        $this->authorizeStudio($request, $module);
        abort_unless($item->module_id === $module->id, 404);
        abort_unless($item->review_status === 'unreviewed', 422, 'Hanya soal yang perlu ditinjau yang bisa diubah.');

        $attributes = $this->questionAttributes($request);
        $approve = $request->input('after') === 'approve';
        $item->update($attributes + ($approve ? ['review_status' => 'verified', 'origin_phase' => 'ujian'] : []));

        return redirect()->to(route('mentor.studio.show', [$module, 'soal' => 'tinjau']).'#langkah-3')
            ->with('status', $approve ? 'Perubahan tersimpan. Soal disetujui dan masuk ke bank ujian.' : 'Perubahan tersimpan. Soal masih perlu ditinjau.');
    }

    /** Isi formulir soal yang sudah diperiksa, siap disimpan ke QuestionItem. */
    private function questionAttributes(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(QuestionItem::TYPE_LABELS))],
            'topic' => ['nullable', 'integer', 'between:0,'.(PackageInspector::TOPIC_COUNT - 1)],
            'stem' => ['required', 'string', 'min:12', 'max:2000'],
            'options' => ['array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:400'],
            'whys' => ['array', 'max:6'],
            'whys.*' => ['nullable', 'string', 'max:400'],
            'correct' => ['array'],
            'correct.*' => ['string', 'max:2'],
            'accepted' => ['nullable', 'string', 'max:400'],
            'numeric' => ['nullable', 'numeric'],
            'tolerance' => ['nullable', 'numeric', 'between:0,0.5'],
            'model_answer' => ['nullable', 'string', 'max:2000'],
            'rubric' => ['nullable', 'string', 'max:2000'],
            'explanation' => ['required', 'string', 'min:10', 'max:2000'],
            'concept' => ['nullable', 'string', 'max:78'],
            'level' => ['required', Rule::in(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'])],
            'difficulty' => ['required', 'integer', 'between:1,3'],
        ]);

        $type = $data['type'];
        $options = [];
        if ($type === 'truefalse') {
            $options = [['key' => 'B', 'text' => 'Benar'], ['key' => 'S', 'text' => 'Salah']];
        } elseif (in_array($type, ['mcq', 'multi'], true)) {
            foreach (array_values($data['options'] ?? []) as $i => $text) {
                if (trim((string) $text) !== '') {
                    $options[] = ['key' => chr(65 + $i), 'text' => $text, 'why' => $data['whys'][$i] ?? ''];
                }
            }
        }

        $correct = array_values($data['correct'] ?? []);
        $answer = match ($type) {
            'mcq', 'truefalse' => ['key' => $correct[0] ?? null],
            'multi' => ['keys' => $correct],
            'short' => [
                'accepted' => array_values(array_filter(array_map('trim', explode(';', (string) ($data['accepted'] ?? ''))))),
                'numeric' => $data['numeric'] ?? null,
                'tolerance' => $data['tolerance'] ?? 0.02,
            ],
            'essay' => [
                'model_answer' => $data['model_answer'] ?? '',
                'rubric' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['rubric'] ?? ''))))),
            ],
        };

        $valid = $this->generator->validate([
            'type' => $type,
            'stem' => $data['stem'],
            'options' => $options,
            'answer' => $answer,
            'explanation' => $data['explanation'],
            'concept' => $data['concept'] ?? '',
            'level' => $data['level'],
        ]);

        if (! $valid) {
            $hint = match ($type) {
                'mcq', 'truefalse' => 'Isi minimal dua pilihan dan tandai satu jawaban benar.',
                'multi' => 'Isi pilihan dan tandai minimal dua jawaban benar.',
                'short' => 'Isi jawaban yang diterima (pisahkan dengan titik koma) atau nilai angkanya.',
                'essay' => 'Isi jawaban model dan minimal dua kriteria rubrik (satu per baris).',
            };

            throw ValidationException::withMessages(['stem' => 'Soal belum lengkap. '.$hint]);
        }

        return $valid + ['topic_index' => $data['topic'] ?? null, 'difficulty' => (int) $data['difficulty']];
    }

    public function reviewQuestion(Request $request, Module $module, QuestionItem $item)
    {
        $this->authorizeStudio($request, $module);
        abort_unless($item->module_id === $module->id, 404);

        $data = $request->validate(['decision' => ['required', 'in:verified,rejected']]);
        $item->update(['review_status' => $data['decision']]
            + ($data['decision'] === 'verified' && $item->origin_phase === QuestionItem::PHASE_DRAFT ? ['origin_phase' => 'ujian'] : []));

        return back()->with('status', $data['decision'] === 'verified' ? 'Soal disetujui dan masuk ke bank ujian.' : 'Soal ditolak dan tidak akan dipakai lagi.');
    }

    public function deleteQuestion(Request $request, Module $module, QuestionItem $item)
    {
        $this->authorizeStudio($request, $module);
        abort_unless($item->module_id === $module->id, 404);

        if ($item->source === 'package') {
            return back()->with('status', 'Soal dari paket dikelola lewat paket HTML. Perbaiki di paket lalu unggah ulang.');
        }

        $item->delete();

        return back()->with('status', 'Soal dihapus dari bank.');
    }

    public function submit(Request $request, Module $module)
    {
        $this->authorizeStudio($request, $module);

        abort_unless($module->status === 'draft', 422, 'Hanya draf yang bisa diajukan.');
        $check = $this->readiness->check($module);
        if (! $check['ready']) {
            return back()->with('submit_failed', true)->with('status', 'Masih ada syarat wajib yang belum terpenuhi. Lihat tanda merah pada daftar periksa.');
        }

        if ($module->isRevision() && ! $this->revisions->diff($module)['any']) {
            return back()->with('status', 'Revisi ini masih sama dengan versi terbit. Ubah isinya dulu sebelum mengajukan.');
        }

        // Nomor pengajuan membuat admin tidak bisa menyetujui halaman lama setelah kiriman ditarik dan diubah.
        $config = (array) $module->simulation_config_json;
        $config['pengajuan'] = ['nomor' => Str::random(20), 'pada' => now()->toIso8601String()];
        $module->update(['status' => 'pending_review', 'revision_note' => null, 'simulation_config_json' => $config]);
        Cache::forget('nyakola_landing_stats');

        $what = $module->isRevision() ? 'Revisi modul '.$module->curriculumCode() : "Modul {$module->code}";
        NyakolaSystemService::logActivity($request->user(), 'module.submitted', "{$what} ({$module->title}) diajukan untuk ditinjau.", 'Module', $module->id);

        return back()->with('status', $module->isRevision()
            ? 'Revisi diajukan. Siswa tetap memakai versi terbit sampai admin menyetujui.'
            : 'Modul diajukan. Admin akan meninjau dengan daftar periksa yang sama.');
    }

    /** Menarik kiriman yang belum diputuskan supaya bisa diubah lagi. */
    public function withdraw(Request $request, Module $module)
    {
        $this->authorizeOwner($request, $module);
        abort_unless($module->status === 'pending_review', 422, 'Modul ini tidak sedang menunggu tinjauan.');

        $module->update(['status' => 'draft']);
        NyakolaSystemService::logActivity($request->user(), 'module.withdrawn', 'Kiriman '.$module->curriculumCode()." ({$module->title}) ditarik penyusunnya untuk diubah.", 'Module', $module->id);

        return back()->with('status', 'Kiriman ditarik. Ubah isinya, lalu ajukan lagi.');
    }

    /** Membuka revisi untuk modul yang sudah terbit. Siswa tetap memakai versi terbit. */
    public function startRevision(Request $request, Module $module)
    {
        $this->authorizeOwner($request, $module);
        $existed = $module->revision() !== null;
        try {
            $revision = $this->revisions->start($module, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('status', $e->getMessage());
        }
        if (! $existed) {
            NyakolaSystemService::logActivity($request->user(), 'module.revision_started', "Revisi modul {$module->code} dibuka.", 'Module', $module->id);
        }

        return redirect()->route('mentor.studio.show', $revision)->with('status', $existed
            ? 'Ini revisi yang sedang berjalan.'
            : 'Revisi dibuat dari versi terbit. Ubah isinya di sini; siswa belum melihat perubahannya.');
    }

    public function cancelRevision(Request $request, Module $module)
    {
        $this->authorizeOwner($request, $module);
        abort_unless($module->isRevision(), 422, 'Modul ini bukan revisi.');
        abort_if($module->status === 'pending_review' && ! $request->user()->isAdmin(), 403, 'Kiriman ini sedang ditinjau admin. Tarik kirimannya dulu.');

        $live = $this->revisions->cancel($module, $request->user());
        NyakolaSystemService::logActivity($request->user(), 'module.revision_cancelled', "Revisi modul {$live->code} dibatalkan. Versi terbit tidak berubah.", 'Module', $live->id);

        return redirect()->route('mentor.studio.show', $live)->with('status', 'Revisi dibatalkan. Versi terbit tidak berubah.');
    }

    private function authorizeOwner(Request $request, Module $module): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isAdmin() || $module->author_id === $user->id, 403, 'Kamu hanya dapat mengelola modul yang kamu susun sendiri.');
    }

    private function authorizeStudio(Request $request, Module $module): void
    {
        $this->authorizeOwner($request, $module);
        if (! $request->isMethod('GET') && ($why = $module->editBlock($request->user()))) {
            abort(403, $why);
        }
    }
}

<?php

namespace App\Services;

use App\Models\Module;
use App\Support\Curriculum;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Support\Collection;

/**
 * Memeriksa 72 slot kurikulum sebelum deploy dan memperkirakan apa yang akan dilakukan CurriculumSeeder pada tiap slot.
 * Hanya membaca. Aturannya diambil dari CurriculumSeeder supaya perkiraan dan pelaksanaannya tidak berbeda.
 */
class SlotAudit
{
    /** Seeder akan berhenti (dan deploy gagal) atau slot tidak akan benar. */
    public const BLOCK = 'TAHAN';

    /** Aman dijalankan, tetapi ada yang perlu diketahui. */
    public const NOTE = 'CATATAN';

    public const OK = 'aman';

    public function __construct(private CurriculumSeeder $curriculum, private PackageImporter $importer) {}

    /**
     * @return array{slots: list<array{code:string,reserved:bool,title:string,id:?int,slug:?string,status:string,owner:string,level:string,plan:string}>,
     *               others: list<array{code:string,id:int,slug:string,status:string,owner:string,level:string,plan:string}>,
     *               counts: array<string,int>, blocked: bool}
     */
    public function run(): array
    {
        $modules = Module::with('author:id,email,role')->withCount(['chapters', 'questionItems'])->orderBy('id')->get();
        $rows = $this->curriculum->curriculumRows();
        $codes = array_column($rows, 'kode');
        $draft = CurriculumSeeder::sampleDraft();
        $stubs = CurriculumSeeder::legacyStubs();

        $slots = array_map(fn (array $row) => $this->slot($row, $modules, $draft, $stubs), $rows);
        $others = $modules->reject(fn (Module $m) => in_array($m->code, $codes, true))
            ->map(fn (Module $m) => $this->other($m, $draft))->values()->all();

        $levels = array_count_values(array_column([...$slots, ...$others], 'level'));

        return [
            'slots' => $slots,
            'others' => $others,
            'counts' => [
                'peta' => count($rows),
                'terisi_sekarang' => count(array_filter($slots, fn ($s) => $s['id'] !== null)),
                'terbit' => count(array_filter($slots, fn ($s) => $s['status'] === 'published')),
                'arsip' => $modules->filter->isArchived()->count() + ($draft ? 1 : 0),
                'revisi' => $modules->filter->isRevision()->count(),
                'dicadangkan' => count(array_filter($slots, fn ($s) => $s['reserved'])),
                'catatan' => $levels[self::NOTE] ?? 0,
                'tahan' => $levels[self::BLOCK] ?? 0,
            ],
            'blocked' => ($levels[self::BLOCK] ?? 0) > 0,
        ];
    }

    private function slot(array $row, Collection $modules, ?Module $draft, array $stubs = []): array
    {
        $code = $row['kode'];
        $package = CurriculumSeeder::PACKAGES[$code] ?? null;
        $slug = $package['slug'] ?? CurriculumSeeder::slotSlug($row);
        // Draf contoh sudah pindah sebelum seeder memeriksa slotnya; stub kosong bawaan (E11-06, E12-02) dialihkan ke slug resminya.
        $archiving = $draft && $draft->code === $code;
        $upgradingStub = $stubs[$code] ?? null;
        $left = $modules->reject(fn (Module $m) => ($archiving && $m->id === $draft->id) || ($upgradingStub && $m->id === $upgradingStub->id));
        $held = $left->where('code', $code)->values();
        $now = $modules->firstWhere('code', $code);

        [$level, $plan] = match (true) {
            $package !== null => $this->package($code, $package, $left->filter(fn (Module $m) => $m->code === $code || $m->slug === $slug)->values()),
            $held->count() > 1 => [self::BLOCK, 'Kode dipakai '.$held->count().' modul (ID '.$held->pluck('id')->join(', ').').'],
            default => $this->unwritten($code, $slug, $held->first(), $left),
        };
        if ($upgradingStub && $level !== self::BLOCK) {
            [$level, $plan] = [self::NOTE, 'Stub kosong lama (ID '.$upgradingStub->id.') dialihkan ke slug resmi '.$slug.'. '.$plan];
        }
        if ($archiving) {
            [$level, $plan] = [$level === self::BLOCK ? $level : self::NOTE,
                'Draf contoh (ID '.$draft->id.') menjadi arsip '.CurriculumSeeder::SAMPLE_DRAFT['code'].' tanpa mengubah ID, pemilik, atau isinya. '.$plan];
        }

        $reserved = isset(CurriculumSeeder::RESERVED[$code]);
        if ($reserved && $package === null && $level !== self::BLOCK) {
            [$level, $plan] = $archiving || $held->isEmpty() || ($held->first()->status === 'coming_soon' && $held->first()->neverOwned())
                ? [$level, $plan.' Dicadangkan untuk modul resmi '.CurriculumSeeder::RESERVED[$code].': tidak bisa diklaim mentor.']
                : [self::NOTE, $plan.' Slot ini dicadangkan untuk modul resmi. Arsipkan karya mentor ini sebelum paket resminya dirilis.'];
        }

        return ['code' => $code, 'reserved' => $reserved, 'title' => $row['judul'], 'id' => $now?->id, 'slug' => $now?->slug, 'status' => $now->status ?? 'belum ada',
            'owner' => $now ? $this->owner($now) : '-', 'level' => $level, 'plan' => $plan];
    }

    /** @return array{0:string,1:string} */
    private function package(string $code, array $meta, Collection $slots): array
    {
        if ($conflict = CurriculumSeeder::slotConflict($code, $slots)) {
            return [self::BLOCK, $conflict.' Seeder akan berhenti dan deploy gagal.'];
        }
        $html = base_path($meta['file']);
        foreach (['paket' => $html, 'bank soal' => database_path('data/bank/'.$code.'.json'), 'materi pendalaman' => ExtraMaterial::pathFor($html)] as $name => $file) {
            if (! is_file($file)) {
                return [self::BLOCK, "Berkas {$name} tidak ada di rilis ini. Seeder akan berhenti dan deploy gagal."];
            }
        }

        return match ($slots->first()?->status) {
            null => [self::NOTE, 'Modul resmi baru akan dibuat dan diterbitkan.'],
            'published' => [self::OK, 'Modul resmi diperbarui.'],
            'coming_soon' => [self::NOTE, 'Slot kosong diisi modul resmi dan diterbitkan.'],
            default => [self::NOTE, 'Modul resmi sedang ditarik dari katalog. Seeder akan menerbitkannya lagi.'],
        };
    }

    /** Slot tanpa paket resmi. @return array{0:string,1:string} */
    private function unwritten(string $code, string $slug, ?Module $held, Collection $modules): array
    {
        $flagship = in_array($code, CurriculumSeeder::FLAGSHIP_LEGACY, true);
        $legacySlug = array_flip(CurriculumSeeder::LEGACY_MAP)[$code] ?? null;
        $held ??= $legacySlug ? $modules->first(fn (Module $m) => $m->slug === $legacySlug && str_starts_with($m->code, 'EBT-')) : null;

        if ($held === null) {
            if ($flagship) {
                return [self::BLOCK, 'Modul bab resmi tidak ditemukan dan tidak dibuat oleh CurriculumSeeder. Pulihkan dari cadangan.'];
            }
            $taken = $modules->firstWhere('slug', $slug);

            return $taken
                ? [self::BLOCK, "Slug {$slug} dipakai modul ID {$taken->id} ({$taken->code}), jadi slot tidak bisa dibuat dengan benar."]
                : [self::NOTE, 'Slot belum ada dan akan dibuat kosong.'];
        }
        if ($flagship) {
            return $held->slug === $legacySlug && $held->delivery === 'native' && $held->is_flagship
                ? [self::OK, 'Modul bab resmi. Isi dan pemiliknya tidak diubah.']
                : [self::NOTE, 'Identitas modul bab resmi berbeda dari bawaan, jadi bank soalnya tidak diperbarui.'];
        }
        if ($held->status !== 'coming_soon') {
            $missing = $this->missingFile($held);

            return [self::NOTE, 'Karya mentor. Tidak disentuh.'.($missing ? ' '.$missing : '')];
        }
        if ($held->slug === $legacySlug) {
            return [self::NOTE, 'Slot masih memakai identitas lama. Tidak diubah; dialihkan saat paket resminya dirilis.'];
        }
        if (! $held->neverOwned()) {
            return [self::NOTE, 'Slot kosong tetapi punya pemilik, jadi tidak bisa diklaim mentor lain. Tidak disentuh.'];
        }

        return $held->slug === $slug
            ? [self::OK, isset(CurriculumSeeder::RESERVED[$code]) ? 'Slot kosong.' : 'Slot kosong. Bisa diklaim mentor.']
            : [self::BLOCK, "Slug slot kosong ini berbeda dari peta ({$slug}). Seeder akan membuat baris kedua untuk kode yang sama."];
    }

    private function other(Module $m, ?Module $draft): array
    {
        [$level, $plan] = match (true) {
            $draft?->id === $m->id => [self::NOTE, 'Draf contoh ditandai sebagai arsip. ID, pemilik, dan isinya tetap.'],
            $m->isArchived() => [self::OK, 'Arsip. Tidak disentuh.'.($m->isRestorable() ? ' Bisa dikembalikan ke '.$m->simulation_config_json['arsip']['code'].'.' : '')],
            $m->isRevision() => [self::OK, 'Revisi modul '.$m->curriculumCode().' yang belum terbit. Tidak disentuh.'],
            in_array($m->slug, CurriculumSeeder::RETIRED_STUBS, true) => [self::NOTE, 'Contoh lama di luar peta. Dihapus seeder bila tidak punya progres siswa.'],
            default => [self::NOTE, 'Kode di luar peta kurikulum. Tidak disentuh.'],
        };
        if ($missing = $this->missingFile($m)) {
            [$level, $plan] = [self::NOTE, $plan.' '.$missing];
        }

        return ['code' => $m->code, 'id' => $m->id, 'slug' => $m->slug, 'status' => $m->isArchived() ? 'arsip' : ($m->isRevision() ? 'revisi' : $m->status),
            'owner' => $this->owner($m), 'level' => $level, 'plan' => $plan];
    }

    private function missingFile(Module $m): ?string
    {
        return $m->package_path && ! is_file($this->importer->absolutePath($m->package_path))
            ? 'Berkas paketnya tidak ada di server ini.' : null;
    }

    /** Peran saja. Nama dan email mentor tidak ikut tercetak di log deploy. */
    private function owner(Module $m): string
    {
        return match (true) {
            $m->author === null && ! $m->neverOwned() => 'mentor (akun dihapus)',
            $m->author === null => 'tim (tanpa pemilik)',
            $m->author->email === 'tim@nyakola.id' => 'akun tim',
            $m->author->email === CurriculumSeeder::SAMPLE_DRAFT['owner'] => 'mentor contoh',
            default => 'mentor',
        };
    }
}

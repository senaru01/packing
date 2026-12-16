<?php

namespace Database\Seeders;

use App\Enums\PackingLine;
use App\Models\Part;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Part export 7L dari manifest 1261447652 (kanban child supplier 5007-1, 9 Des 2026).
 *
 * Polanya sama dengan part 7L yang sudah ada: data disalin dari part yang sama di dock 1L
 * (qty, packing special, unique STEP, keypoint & gambar), kode kanban = part no tanpa "-" + "0052".
 * Aman dijalankan ulang: part dicari dari kode kanban.
 */
class Export7lPartSeeder extends Seeder
{
    public const DOCK = '7L';

    private const SOURCE_DOCK = '1L';

    /**
     * Part no => unique no di kanban child (untuk memastikan part sumber benar).
     *
     * @var array<string, string>
     */
    private const PARTS = [
        '82715-0DM60' => '2573',
        '82715-0DM70' => '2574',
        '82715-0K461' => '1508',
        '82715-0K470' => '1509',
        '68946-0K060' => '7119',
        '47356-KK030' => '7117',
        '68945-0K060' => '7118',
        '68947-0K050' => '7120',
        '68948-0K050' => '7121',
        '90460-T0005' => '1527',
        '90460-T0020' => '6203',
        '89667-0K310' => '7950',
        '89668-0K310' => '7953',
        '48824-0K010' => '1503',
    ];

    /**
     * Part yang belum ada di dock mana pun: diisi dari kanban child saja, data packing dilengkapi Admin.
     *
     * @var array<string, array<string, mixed>>
     */
    private const NEW_PARTS = [
        '46451-0K051' => ['part_name' => 'BRACKET CABLE SUPPORT', 'unique_no' => '5913', 'qty_per_box' => 10],
    ];

    /**
     * Part special tanpa kanban header (konfirmasi 9 Des 2026): kanban child langsung discan di kolom header.
     *
     * @var list<string>
     */
    public const WITHOUT_HEADER = ['48824-0K010', '89667-0K310', '89668-0K310', '46451-0K051'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::PARTS as $partNo => $uniqueNo) {
            $source = Part::query()
                ->forLine(PackingLine::Tmmin)
                ->where('part_no', $partNo)
                ->where('dock', self::SOURCE_DOCK)
                ->with('keypoints')
                ->first();

            if (! $source || $source->unique_no !== $uniqueNo) {
                $this->command?->warn("Lewati {$partNo}: part dock ".self::SOURCE_DOCK." dengan unique {$uniqueNo} tidak ditemukan.");

                continue;
            }

            $this->cloneFrom($source);
        }

        foreach (self::NEW_PARTS as $partNo => $attributes) {
            Part::query()->firstOrCreate(['kanban_code' => self::kanbanCode($partNo)], [
                ...$attributes,
                'line' => PackingLine::Tmmin,
                'part_no' => $partNo,
                'dock' => self::DOCK,
                'adm_code' => '-00-KZ',
                'label_pattern' => $partNo,
                'customer' => 'PT TMMIN',
                'cycle_time_seconds' => 0,
                'tag_count' => 0,
                'is_active' => true,
            ]);
        }

        Part::query()
            ->forLine(PackingLine::Tmmin)
            ->where('dock', self::DOCK)
            ->whereIn('part_no', self::WITHOUT_HEADER)
            ->update(['ships_without_header' => true]);
    }

    /**
     * Kode kanban TMMIN dock 7L, mis. 82715-0K461 → 827150K4610052.
     */
    public static function kanbanCode(string $partNo): string
    {
        return str_replace('-', '', mb_strtoupper($partNo)).'0052';
    }

    private function cloneFrom(Part $source): void
    {
        $part = Part::query()->firstOrNew(['kanban_code' => self::kanbanCode($source->part_no)]);

        if ($part->exists) {
            return;
        }

        $part->fill([
            ...$source->only([
                'line', 'part_no', 'adm_code', 'part_name', 'unique_no', 'label_pattern', 'qty_per_box', 'box_type',
                'customer', 'cycle_time_seconds', 'unique_step', 'special_packing_qty', 'special_packing_type',
                'anti_rust_oil', 'tag_count', 'is_active',
            ]),
            'dock' => self::DOCK,
            'illustration' => $this->copyImage($source->illustration ?? self::illustrationFromOtherDock($source)),
        ])->save();

        foreach ($source->keypoints as $keypoint) {
            $part->keypoints()->create([
                ...$keypoint->only(['sequence', 'material', 'packing_type', 'qty']),
                'image' => $this->copyImage($keypoint->image),
            ]);
        }
    }

    /**
     * Beberapa part dock 1L tidak punya gambar, padahal dock lain (mis. 7N) punya.
     */
    public static function illustrationFromOtherDock(Part $source): ?string
    {
        return Part::query()
            ->forLine(PackingLine::Tmmin)
            ->where('part_no', $source->part_no)
            ->whereNotNull('illustration')
            ->value('illustration');
    }

    /**
     * Gambar disalin ke nama -7L- agar mengganti / menghapus gambar 7L tidak mengubah gambar dock 1L.
     */
    private function copyImage(?string $path): ?string
    {
        $disk = Storage::disk('public');

        if (! $path || ! $disk->exists($path)) {
            return null;
        }

        $target = preg_replace('/-'.self::SOURCE_DOCK.'-/', '-'.self::DOCK.'-', $path, 1);

        if ($target === $path) {
            $target = preg_replace('/(\.\w+)$/', '-'.self::DOCK.'$1', $path);
        }

        if (! $disk->exists($target)) {
            $disk->copy($path, $target);
        }

        return $target;
    }
}

<?php

namespace Database\Seeders;

use App\Enums\PackingLine;
use App\Models\Part;
use App\Models\WeighingPart;
use App\Services\PartImageStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Master Timbangan dari sheet "Database" Form Timbangan Ekport.xlsb → database/data/tmmin_weighing.json.
 * Kunci = kode kanban (kolom QrCode). Baris tanpa QrCode memakai kode kanban part TMMIN yang sama (part no & qty/box);
 * bila tidak ada, baris dilewati karena tidak bisa discan.
 * Gambar folder Picture ada di storage/app/public/parts/timbangan.
 */
class TmminWeighingSeeder extends Seeder
{
    public const DATA_FILE = 'data/tmmin_weighing.json';

    public function run(PartImageStore $images): void
    {
        /** @var list<array{kanban_code: ?string, part_no: string, qty_per_box: int, weight_per_box: float, weight_min: float, weight_max: float, weight_per_pcs: float, image: ?string}> $rows */
        $rows = json_decode(file_get_contents(database_path(self::DATA_FILE)), true);
        $skipped = [];

        DB::transaction(function () use ($rows, $images, &$skipped): void {
            foreach ($rows as $row) {
                $tmminPart = Part::query()
                    ->forLine(PackingLine::Tmmin)
                    ->where('part_no', $row['part_no'])
                    ->where('qty_per_box', $row['qty_per_box'])
                    ->orderByDesc('is_active')
                    ->orderByRaw('kanban_code is null')
                    ->first();

                $kanbanCode = $row['kanban_code'] ?? $tmminPart?->kanban_code;

                if (! $kanbanCode) {
                    $skipped[] = $row['part_no'];

                    continue;
                }

                $image = $row['image'] && Storage::disk('public')->exists($row['image']) ? $row['image'] : null;

                if ($image) {
                    $images->optimizeInPlace($image);
                }

                WeighingPart::updateOrCreate(['kanban_code' => $kanbanCode], [
                    'part_no' => $row['part_no'],
                    'part_name' => $tmminPart?->part_name,
                    'label_pattern' => $tmminPart?->label_pattern ?: $row['part_no'],
                    'qty_per_box' => $row['qty_per_box'],
                    'weight_per_box' => $row['weight_per_box'],
                    'weight_min' => $row['weight_min'],
                    'weight_max' => $row['weight_max'],
                    'weight_per_pcs' => $row['weight_per_pcs'],
                    'image' => $image ?? $tmminPart?->illustration,
                    'is_active' => true,
                ]);
            }
        });

        if ($skipped !== [] && $this->command) {
            $this->command->warn('Tanpa kode kanban, tidak diimpor: '.implode(', ', $skipped));
        }
    }
}

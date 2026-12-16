<?php

namespace Database\Seeders;

use App\Enums\PackingLine;
use App\Models\Part;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Import master part + keypoint:
 * - ADM D40L Ver 2.5: sheet "D40L" & "Data Keypoint" → database/data/parts.json
 * - TMMIN CEVD Ver 5.0: sheet "CEVD" → database/data/tmmin_parts.json (gambar di subfolder tmmin/)
 * Gambar disimpan di storage/app/public/parts dengan nama file yang sama seperti folder Picture.
 */
class PartSeeder extends Seeder
{
    public function run(): void
    {
        $this->import(PackingLine::Adm, 'data/parts.json', fn (array $row): array => ['part_no' => $row['part_no']]);

        // Part no TMMIN boleh kembar (beda dock), kuncinya kode kanban. Baris tanpa kode kanban diimpor nonaktif.
        $this->import(PackingLine::Tmmin, 'data/tmmin_parts.json', fn (array $row): array => $row['kanban_code']
            ? ['kanban_code' => $row['kanban_code']]
            : ['part_no' => $row['part_no'], 'dock' => $row['dock'], 'kanban_code' => null]);
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $keyFor
     */
    private function import(PackingLine $line, string $file, callable $keyFor): void
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = json_decode(file_get_contents(database_path($file)), true);

        DB::transaction(function () use ($rows, $line, $keyFor): void {
            foreach ($rows as $row) {
                $part = Part::updateOrCreate(
                    ['line' => $line, ...$keyFor($row)],
                    [
                        ...Arr::except($row, ['keypoints', 'illustration']),
                        ...($line === PackingLine::Tmmin
                            ? ['tag_count' => Part::splitTagCount($row['qty_per_box'], $row['special_packing_qty'])]
                            : []),
                        'illustration' => $this->imagePath($row['illustration']),
                    ],
                );

                $part->keypoints()->delete();

                foreach ($row['keypoints'] as $keypoint) {
                    $part->keypoints()->create([
                        ...$keypoint,
                        'image' => $this->imagePath($keypoint['image']),
                    ]);
                }
            }
        });
    }

    private function imagePath(?string $fileName): ?string
    {
        return $fileName ? Part::IMAGE_DIRECTORY.'/'.$fileName : null;
    }
}

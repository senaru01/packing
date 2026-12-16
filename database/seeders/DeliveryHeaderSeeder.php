<?php

namespace Database\Seeders;

use App\Enums\HeaderMatchRule;
use App\Models\DeliveryHeader;
use Illuminate\Database\Seeder;

/**
 * Master Header 7L dari manifest 1261447652 (kanban header & kanban child supplier 5007-1, 9 Des 2026),
 * isi box final sesuai konfirmasi 9 Des 2026. Part tanpa kanban header: 48824-0K010, 89667-0K310, 89668-0K310, 46451-0K051.
 * Aman dijalankan ulang: header dicari dari destination + case code + box no.
 */
class DeliveryHeaderSeeder extends Seeder
{
    /**
     * @var list<array{0: string, 1: string, 2: string, 3: HeaderMatchRule, 4: ?string, 5: array<string, string>}>
     */
    private const HEADERS = [
        ['717C', 'Y3', '053', HeaderMatchRule::All, null, [
            '82715-0DM60-00' => 'BRACKET WIRING HARNESS CLAMP',
            '82715-0DM70-00' => 'BRACKET WIRING HARNESS CLAMP',
        ]],
        ['811C', 'C4', '106', HeaderMatchRule::All, null, [
            '82715-0K461-00' => 'BRACKET WIRING HARNESS CLAMP',
            '82715-0K470-00' => 'BRACKET WIRING HARNESS CLAMP',
        ]],
        ['811C', 'C4', '107', HeaderMatchRule::All, null, [
            '68946-0K060-00' => 'BRACKET BACK DOOR DAMPER STAY UPR',
        ]],
        ['811C', 'C4', '108', HeaderMatchRule::All, null, [
            '47356-KK030-00' => 'BRACKET FLEXIBLE HOSE NO.6',
            '68945-0K060-00' => 'BRACKET BACK DOOR DAMPER STAY UPR',
            '68947-0K050-00' => 'BRACKET BACK DOOR DAMPER STAY LWR',
        ]],
        ['811C', 'C4', '109', HeaderMatchRule::All, null, [
            '68948-0K050-00' => 'BRACKET BACK DOOR DAMPER STAY LWR',
        ]],
        ['547A', 'E5', '121', HeaderMatchRule::All, null, [
            '90460-T0005-00' => 'CLAMP HOSE',
            '90460-T0020-00' => 'CLAMP HOSE',
        ]],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::HEADERS as [$destination, $caseCode, $boxNo, $rule, $note, $parts]) {
            $header = DeliveryHeader::updateOrCreate(
                ['destination' => $destination, 'case_code' => $caseCode, 'box_no' => $boxNo],
                ['match_rule' => $rule, 'note' => $note, 'is_active' => true],
            );

            foreach ($parts as $partNo => $partName) {
                $header->parts()->updateOrCreate(['part_no' => $partNo], ['part_name' => $partName]);
            }

            $header->parts()->whereNotIn('part_no', array_keys($parts))->delete();
        }
    }
}

<?php

namespace Tests\Feature;

use App\Enums\PackingLine;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TmminPackingTest extends TestCase
{
    use RefreshDatabase;

    private const KANBAN = '896680K2000052';

    private const LABEL_OK = 'AMC 04 L 26 N_92_89668-0K200_1_QC';

    private User $operator;

    private Part $part;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['name' => 'Ahmad Fatah']);
        $this->atWorkstation(Workstation::Tmmin);
        $this->part = Part::factory()->tmmin()->withSpecialPacking(4)->create([
            'part_no' => '89668-0K200',
            'label_pattern' => '89668-0K200',
            'kanban_code' => self::KANBAN,
            'qty_per_box' => 40,
            'special_packing_qty' => 10,
            'special_packing_type' => 'Perplastik',
        ]);
    }

    public function test_tmmin_kanban_is_matched_by_code_and_can_be_scanned_for_every_box(): void
    {
        foreach ([1, 2] as $box) {
            $this->actingAs($this->operator)
                ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => self::KANBAN, 'label' => self::LABEL_OK.$box])
                ->assertOk()
                ->assertJsonPath('log.status', 'ok')
                ->assertJsonPath('log.line', 'tmmin')
                ->assertJsonPath('log.part.part_no', '89668-0K200')
                ->assertJsonPath('log.part.adm_code', '7L')
                ->assertJsonPath('log.part.special_packing.tag_count', 4)
                ->assertJsonPath('today_count', $box);
        }
    }

    public function test_same_part_no_on_adm_line_is_not_used_for_tmmin(): void
    {
        Part::factory()->create(['part_no' => '77350-0K080', 'label_pattern' => '77350-0K080']);

        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => '773500K0800052', 'label' => 'A_1_77350-0K080_1'])
            ->assertJsonPath('log.status', 'unregistered')
            ->assertJsonPath('locked', false);
    }

    public function test_short_kanban_gets_spr_suffix_like_vba(): void
    {
        Part::factory()->tmmin()->create(['part_no' => '82715-BZR30', 'label_pattern' => '82715-BZR30', 'kanban_code' => '82715BZR3000SPR']);

        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => '82715BZR3000', 'label' => 'ACT 21 L 24 N_66_82715-BZR30_1_QC'])
            ->assertJsonPath('log.status', 'ok')
            ->assertJsonPath('log.module_no', '82715BZR3000SPR');
    }

    public function test_wrong_label_locks_tmmin_station(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => self::KANBAN, 'label' => 'A_1_89667-0K190_1'])
            ->assertJsonPath('log.status', 'mismatch')
            ->assertJsonPath('locked', true);
    }

    public function test_each_bag_gets_its_own_child_label_with_qr_and_main_label_comes_after_last_bag(): void
    {
        $logId = $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => self::KANBAN, 'label' => self::LABEL_OK])
            ->json('log.id');
        $log = PackingLog::findOrFail($logId);

        foreach ([1, 2, 3] as $bag) {
            $this->postJson(route('packing.special-tag', $log))
                ->assertJsonPath('tag_no', $bag)
                ->assertJsonPath('main_label_url', null);
        }

        $this->postJson(route('packing.special-tag', $log))
            ->assertJsonPath('tag_no', 4)
            ->assertJsonPath('main_label_url', route('label.main', $log));

        $this->get(route('label.special', [$log, 2]).'?print=0')
            ->assertOk()
            ->assertSee('Tag 2/4')
            ->assertSee('Perplastik')
            ->assertSee('data:image/svg+xml', false);

        $this->assertStringContainsString('#2/4#10#', $log->fresh()->specialTagQrContent(2));
        $this->assertNotSame($log->specialTagQrContent(1), $log->specialTagQrContent(2));

        $this->get(route('label.special', [$log, 5]).'?print=0')->assertNotFound();

        $this->get(route('label.main', $log).'?print=0')
            ->assertOk()
            ->assertSee('SPR STEP TMMIN CEVD Ver.6.0')
            ->assertSee('Part Nomor')
            ->assertSee('89668-0K200')
            ->assertSee('Ahmad Fatah');
        $this->assertSame(self::KANBAN, $log->mainQrContent());
    }

    public function test_last_bag_holds_the_remainder(): void
    {
        $part = Part::factory()->tmmin()->withSpecialPacking(3)->make(['qty_per_box' => 25, 'special_packing_qty' => 10]);

        $this->assertSame([10, 10, 5], [$part->specialTagQty(1), $part->specialTagQty(2), $part->specialTagQty(3)]);
    }

    public function test_tmmin_special_tag_count_is_qty_divided_by_special_qty(): void
    {
        $this->actingAs(User::factory()->admin('123456')->create())
            ->post(route('parts.store'), [
                'line' => 'tmmin',
                'part_no' => '51035-KK010',
                'kanban_code' => '51035KK0100062',
                'label_pattern' => '51035-KK010',
                'qty_per_box' => 100,
                'customer' => 'PT TMMIN',
                'cycle_time_seconds' => 0,
                'special_packing_qty' => 10,
                'special_packing_type' => 'Perwire',
                'tag_count' => 0,
                'is_active' => 1,
            ])
            ->assertRedirect(route('parts.index', ['line' => 'tmmin']));

        $this->assertSame(10, Part::where('kanban_code', '51035KK0100062')->value('tag_count'));
        $this->assertSame(0, Part::splitTagCount(100, null));
        $this->assertSame(3, Part::splitTagCount(25, 10));
    }

    public function test_packing_page_remembers_selected_line(): void
    {
        $this->actingAs($this->operator)
            ->get(route('packing.line', PackingLine::Tmmin))
            ->assertOk()
            ->assertSee('Kode Kanban TMMIN');

        // Operator di menu TMMIN PBOD: "/" selalu kembali ke menu tersebut.
        $this->get(route('packing.index'))->assertRedirect(route('packing.line', PackingLine::Tmmin));
        $this->get(route('packing.line', PackingLine::Adm))->assertRedirect(route('packing.line', PackingLine::Tmmin));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\PackingLine;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Export7lStockTest extends TestCase
{
    use RefreshDatabase;

    private const LABEL = 'A 20 L 24 A_1_51035-KK010_8';

    private User $operator;

    private Part $part;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create();
        $this->atWorkstation(Workstation::Export7l);
        $this->part = Part::factory()->tmmin()->withSpecialPacking(3)->create([
            'part_no' => '51035-KK010',
            'label_pattern' => '51035-KK010',
            'dock' => '7L',
            'qty_per_box' => 30,
            'special_packing_qty' => 10,
            'special_packing_type' => 'Perwire',
        ]);
    }

    private function scan(string $label = self::LABEL): PackingLog
    {
        $id = $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => $label])
            ->assertOk()
            ->json('log.id');

        return PackingLog::findOrFail($id);
    }

    public function test_label_only_scan_shows_keypoints_and_special_labels_without_box_label(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->assertOk()
            ->assertJsonPath('log.status', 'ok')
            ->assertJsonPath('log.label_url', null)
            ->assertJsonPath('log.part.special_packing.tag_count', 3)
            ->assertJsonPath('log.part.stock.bags', 0);
    }

    public function test_each_printed_special_label_adds_one_stock_and_last_label_completes(): void
    {
        $log = $this->scan();

        $this->postJson(route('packing.special-tag', $log))
            ->assertJsonPath('completed', false)
            ->assertJsonPath('stock.bags', 1)
            ->assertJsonPath('stock.qty', 10)
            ->assertJsonPath('today_count', 1);
        $this->postJson(route('packing.special-tag', $log))->assertJsonPath('stock.bags', 2);
        $this->postJson(route('packing.special-tag', $log))
            ->assertJsonPath('completed', true)
            ->assertJsonPath('main_label_url', null)
            ->assertJsonPath('stock.bags', 3)
            ->assertJsonPath('stock.qty', 30);

        $this->postJson(route('packing.special-tag', $log))->assertStatus(422);
        $this->assertSame(['bags' => 3, 'qty' => 30], StockMovement::balanceFor($this->part));

        $this->get(route('label.special', [$log, 3]).'?print=0')->assertOk()->assertSee('Tag 3/3 51035-KK010')->assertSee('INPECTION DATE');
        $this->get(route('label.main', $log).'?print=0')->assertNotFound();
    }

    public function test_same_internal_label_cannot_become_stock_twice(): void
    {
        $log = $this->scan();
        foreach ([1, 2, 3] as $tag) {
            $this->postJson(route('packing.special-tag', $log))->assertOk();
        }

        $this->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->assertJsonPath('log.status', 'duplicate')
            ->assertJsonPath('log.special_tag_url', null)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'LABEL INTERNAL SUDAH DISCAN'));
    }

    public function test_rescanning_label_with_incomplete_special_labels_resumes_printing_the_rest(): void
    {
        $log = $this->scan();
        $this->postJson(route('packing.special-tag', $log))->assertOk();

        $this->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->assertOk()
            ->assertJsonPath('resumed', true)
            ->assertJsonPath('log.id', $log->id)
            ->assertJsonPath('log.status', 'ok')
            ->assertJsonPath('log.special_tags_printed', 1);

        $this->assertSame(1, PackingLog::count());
        $this->postJson(route('packing.special-tag', $log))->assertJsonPath('tag_no', 2);
    }

    public function test_another_operator_can_finish_incomplete_special_labels(): void
    {
        $log = $this->scan();
        $this->postJson(route('packing.special-tag', $log))->assertOk();

        $this->actingAs(User::factory()->create())
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->assertJsonPath('resumed', true);

        $this->postJson(route('packing.special-tag', $log))->assertJsonPath('tag_no', 2);
        $this->get(route('label.special', [$log, 2]).'?print=0')->assertOk();
    }

    public function test_special_label_shows_rack_address(): void
    {
        $this->part->update(['rack_address' => 'RAK-B-03']);
        $log = $this->scan();

        $this->get(route('label.special', [$log, 1]).'?print=0')
            ->assertOk()
            ->assertSee('Address :')
            ->assertSee('RAK-B-03');
    }

    public function test_only_parts_with_dock_7l_are_accepted(): void
    {
        $this->part->update(['dock' => '8N']);

        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->assertJsonPath('log.status', 'unregistered')
            ->assertJsonPath('locked', false);
    }

    public function test_part_without_special_packing_is_one_label_for_the_whole_box(): void
    {
        $this->part->update(['tag_count' => 0, 'special_packing_qty' => null]);
        $log = $this->scan();

        $this->postJson(route('packing.special-tag', $log))
            ->assertJsonPath('completed', true)
            ->assertJsonPath('stock.qty', 30);
    }

    public function test_stock_page_is_for_admin_only(): void
    {
        $log = $this->scan();
        $this->postJson(route('packing.special-tag', $log));

        $this->actingAs($this->operator)->get(route('stock.index'))->assertForbidden();

        $this->actingAs(User::factory()->admin('123456')->create())
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('51035-KK010')
            ->assertSee('Stok Export 7L');
    }

    public function test_export_7l_page_shows_label_only_scan(): void
    {
        $this->actingAs($this->operator)
            ->get(route('packing.line', PackingLine::Export7l))
            ->assertOk()
            ->assertSee('Pembentukan Stok Export 7L')
            ->assertSee('Label 7L hari ini');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Workstation;
use App\Models\User;
use App\Models\WeighingLog;
use App\Models\WeighingPart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TmminWeighingTest extends TestCase
{
    use RefreshDatabase;

    private const KANBAN = '53741KK0100062';

    private const LABEL = 'AMC 04 L 26 N_92_53741-KK010_1_QC';

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create();
        WeighingPart::factory()->create([
            'kanban_code' => self::KANBAN,
            'part_no' => '53741-KK010',
            'label_pattern' => '53741-KK010',
            'qty_per_box' => 100,
            'weight_per_box' => 3470,
            'weight_min' => 3459.59,
            'weight_max' => 3480.41,
            'weight_per_pcs' => 34.7,
        ]);
    }

    private function scan(string $kanban = self::KANBAN, string $label = self::LABEL): WeighingLog
    {
        $id = $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.scan'), ['kanban' => $kanban, 'label' => $label])
            ->assertOk()
            ->json('log.id');

        return WeighingLog::findOrFail($id);
    }

    public function test_operator_at_weighing_station_sees_only_weighing_menu(): void
    {
        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->get(route('weighing.index'))
            ->assertOk()
            ->assertSee('TIMBANG TMMIN');

        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->get(route('packing.line', 'tmmin'))
            ->assertRedirect(route('weighing.index'));
    }

    public function test_tmmin_packing_operator_cannot_use_weighing_menu(): void
    {
        $this->actingAs($this->operator)->atWorkstation(Workstation::Tmmin)
            ->postJson(route('weighing.scan'), ['kanban' => self::KANBAN, 'label' => self::LABEL])
            ->assertForbidden();
    }

    public function test_scan_ok_shows_standard_then_weight_in_range_completes_box(): void
    {
        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.scan'), ['kanban' => self::KANBAN, 'label' => self::LABEL])
            ->assertJsonPath('log.status', 'ok')
            ->assertJsonPath('log.part.min', 3459.59)
            ->assertJsonPath('log.part.max', 3480.41)
            ->assertJsonPath('log.qty', 100);

        $log = WeighingLog::latest('id')->firstOrFail();

        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.weigh', $log), ['weight' => 3470.5])
            ->assertJsonPath('result', 'ok')
            ->assertJsonPath('passed', true)
            ->assertJsonPath('today_count', 1);

        $this->assertSame('ok', $log->refresh()->result->value);
        $this->assertNotNull($log->completed_at);
    }

    public function test_weight_out_of_range_requires_manual_count_matching_kanban_qty(): void
    {
        $log = $this->scan();

        $this->actingAs($this->operator)
            ->postJson(route('weighing.weigh', $log), ['weight' => 3400])
            ->assertJsonPath('result', 'ng')
            ->assertJsonPath('estimate_qty', 98);

        $this->actingAs($this->operator)
            ->postJson(route('weighing.manual-count', $log), ['qty' => 98])
            ->assertJsonPath('result', 'manual_ng')
            ->assertJsonPath('passed', false);
        $this->assertTrue($log->refresh()->awaitsWeighing());

        $this->actingAs($this->operator)
            ->postJson(route('weighing.manual-count', $log), ['qty' => 100])
            ->assertJsonPath('result', 'manual_ok')
            ->assertJsonPath('passed', true);

        $this->assertSame('manual', $log->refresh()->result->value);
        $this->assertSame(['ng', 'manual_ng', 'manual_ok'], $log->attempts()->pluck('result')->map->value->all());
    }

    public function test_manual_count_is_only_allowed_after_a_failed_weighing(): void
    {
        $log = $this->scan();

        $this->actingAs($this->operator)
            ->postJson(route('weighing.manual-count', $log), ['qty' => 100])
            ->assertStatus(422);
    }

    public function test_finished_box_cannot_be_weighed_again(): void
    {
        $log = $this->scan();
        $this->actingAs($this->operator)->postJson(route('weighing.weigh', $log), ['weight' => 3470]);

        $this->actingAs($this->operator)
            ->postJson(route('weighing.weigh', $log), ['weight' => 3000])
            ->assertStatus(422);
    }

    public function test_unknown_kanban_only_asks_to_scan_again(): void
    {
        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.scan'), ['kanban' => '99999KK0100062', 'label' => self::LABEL])
            ->assertOk()
            ->assertJsonPath('log.status', 'unregistered')
            ->assertJsonPath('locked', false);

        $this->assertSame('ok', $this->scan()->status->value);
    }

    public function test_wrong_label_locks_station_until_admin_unlocks(): void
    {
        User::factory()->admin('123456')->create(['nik' => '5555']);

        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.scan'), ['kanban' => self::KANBAN, 'label' => 'A_1_53742-KK010_1'])
            ->assertOk()
            ->assertJsonPath('log.status', 'mismatch')
            ->assertJsonPath('locked', true)
            ->assertJsonPath('lock.kanban', '53741-KK010')
            ->assertJsonPath('lock.label', '53742-KK010');
        $this->assertNull(WeighingLog::latest('id')->first()->result);

        $this->postJson(route('weighing.scan'), ['kanban' => self::KANBAN, 'label' => self::LABEL])
            ->assertStatus(423)
            ->assertJsonPath('locked', true);
        $this->get(route('weighing.index'))->assertSee('53742-KK010');

        $this->postJson(route('weighing.unlock'), ['nik' => '5555', 'pin' => '000000'])->assertStatus(422);
        $this->postJson(route('weighing.unlock'), ['nik' => '5555', 'pin' => '123456', 'note' => 'label diganti'])->assertOk();

        $this->assertSame('label diganti', WeighingLog::query()->where('status', 'mismatch')->value('unlock_note'));
        $this->assertSame('ok', $this->scan()->status->value);
    }

    public function test_twelve_character_kanban_from_excel_is_found(): void
    {
        WeighingPart::factory()->create(['kanban_code' => '46521BZ05000', 'part_no' => '46521-BZ050', 'label_pattern' => '46521-BZ050']);

        $this->assertSame('ok', $this->scan('46521BZ05000', 'A_1_46521-BZ050_1')->status->value);
    }

    public function test_other_operator_cannot_weigh_the_box(): void
    {
        $log = $this->scan();

        $this->actingAs(User::factory()->create())->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.weigh', $log), ['weight' => 3470])
            ->assertForbidden();
    }

    public function test_tmmin_packing_no_longer_asks_for_weighing(): void
    {
        $this->assertStringNotContainsString('weigh-panel', $this->actingAs($this->operator)->atWorkstation(Workstation::Tmmin)->get(route('packing.line', 'tmmin'))->getContent());
    }

    public function test_admin_manages_master_and_report(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('weighing-parts.store'), [
            'kanban_code' => '57771kk0100062',
            'part_no' => '57771-kk010',
            'qty_per_box' => 20,
            'weight_per_box' => 7938,
            'weight_min' => 7818.93,
            'weight_max' => 8057.07,
            'weight_per_pcs' => 396.9,
            'is_active' => 1,
        ])->assertRedirect(route('weighing-parts.index'));

        $this->assertDatabaseHas('weighing_parts', ['kanban_code' => '57771KK0100062', 'label_pattern' => '57771-KK010']);

        $this->scan();
        $this->actingAs($admin)->get(route('weighing-report.index'))->assertOk()->assertSee('53741KK0100062');
        $this->actingAs($admin)->get(route('weighing-report.export'))->assertOk();
    }

    public function test_master_rejects_min_above_max(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('weighing-parts.store'), [
            'kanban_code' => '57771KK0100062', 'part_no' => '57771-KK010', 'qty_per_box' => 20,
            'weight_per_box' => 7938, 'weight_min' => 8100, 'weight_max' => 8000,
        ])->assertSessionHasErrors('weight_min');
    }
}

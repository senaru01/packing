<?php

namespace Tests\Feature;

use App\Enums\ScanStatus;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $andi;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();

        $this->andi = User::factory()->create(['name' => 'Andi Purnawanto']);
        $this->sri = User::factory()->create(['name' => 'Sri Rahayu']);
        $part = Part::factory()->create();

        $this->travelTo(Carbon::parse('2026-12-03 08:00'));
        $this->log($this->andi, $part, ScanStatus::Ok, 20, 3);
        $this->log($this->sri, $part, ScanStatus::Ok, 10, 1);

        $this->travelTo(Carbon::parse('2026-12-04 08:00'));
        $this->log($this->andi, $part, ScanStatus::Ok, 20, 2);
        $this->log($this->andi, $part, ScanStatus::Mismatch, 20, 1);
    }

    public function test_operator_summary_counts_achievement_per_operator(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('report.index', ['from' => '2026-12-03', 'to' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Pencapaian per Operator');

        $summary = $response->viewData('operatorSummary')->keyBy(fn (object $row): string => $row->user->name);

        $this->assertSame(5, (int) $summary['Andi Purnawanto']->ok_boxes);
        $this->assertSame(100, (int) $summary['Andi Purnawanto']->ok_qty);
        $this->assertSame(1, (int) $summary['Andi Purnawanto']->mismatch);
        $this->assertSame(83.3, $summary['Andi Purnawanto']->accuracy);
        $this->assertSame(1, (int) $summary['Sri Rahayu']->ok_boxes);

        $matrix = $response->viewData('dailyMatrix');
        $andi = $matrix['rows']->firstWhere('user.id', $this->andi->id);

        $this->assertSame(['2026-12-03' => 3, '2026-12-04' => 2], $andi['counts']);
        $this->assertSame(['2026-12-03' => 4, '2026-12-04' => 2], $matrix['dayTotals']);
        $this->assertCount(2, $response->viewData('days'));
    }

    public function test_operator_daily_recap_can_be_exported(): void
    {
        $csv = $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('report.export-operators', ['from' => '2026-12-03', 'to' => '2026-12-04']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Tanggal;NIK;Operator;"Box OK"', $csv);
        $this->assertStringContainsString("2026-12-04;{$this->andi->nik};\"Andi Purnawanto\";2;40;1;0;0;66.7", $csv);
        $this->assertStringContainsString("2026-12-03;{$this->sri->nik};\"Sri Rahayu\";1;10;0;0;0;100", $csv);
    }

    public function test_operator_cannot_open_operator_recap(): void
    {
        $this->actingAs($this->andi)->atWorkstation(Workstation::Adm)->get(route('report.export-operators'))->assertForbidden();
    }

    private function log(User $user, Part $part, ScanStatus $status, int $qty, int $times): void
    {
        foreach (range(1, $times) as $index) {
            PackingLog::create([
                'user_id' => $user->id,
                'part_id' => $part->id,
                'status' => $status,
                'ekanban_raw' => "EK-{$user->id}-{$status->value}-{$index}-".now()->timestamp,
                'ekanban_hash' => hash('sha256', "{$user->id}{$status->value}{$index}".now()->timestamp),
                'label_raw' => 'LBL',
                'qty' => $qty,
            ]);
        }
    }
}

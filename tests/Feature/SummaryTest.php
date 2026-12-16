<?php

namespace Tests\Feature;

use App\Enums\PackingLine;
use App\Enums\ScanStatus;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_is_for_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->atWorkstation(Workstation::Adm)->get(route('summary.index'))->assertForbidden();
    }

    public function test_summary_combines_all_lines(): void
    {
        $operator = User::factory()->create(['name' => 'Budi Operator']);
        $admPart = Part::factory()->create();
        $tmminPart = Part::factory()->tmmin()->create();

        foreach ([[$admPart, PackingLine::Adm, ScanStatus::Ok], [$admPart, PackingLine::Adm, ScanStatus::Mismatch], [$tmminPart, PackingLine::Tmmin, ScanStatus::Ok]] as [$part, $line, $status]) {
            PackingLog::create([
                'user_id' => $operator->id,
                'part_id' => $part->id,
                'line' => $line,
                'status' => $status,
                'ekanban_raw' => 'X',
                'ekanban_hash' => fake()->sha256(),
                'label_raw' => 'Y',
                'qty' => 10,
                'unlocked_at' => now(),
            ]);
        }

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('summary.index'))
            ->assertOk()
            ->assertSee('General Summary')
            ->assertSee('Budi Operator')
            ->assertViewHas('lines', fn ($lines): bool => $lines['adm']['ok'] === 1 && $lines['adm']['ng'] === 1 && $lines['tmmin']['ok'] === 1)
            ->assertViewHas('operators', fn ($operators): bool => $operators->first()->total === 2 && $operators->first()->ng === 1);
    }
}

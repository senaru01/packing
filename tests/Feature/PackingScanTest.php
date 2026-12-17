<?php

namespace Tests\Feature;

use App\Enums\ScanStatus;
use App\Enums\Workstation;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackingScanTest extends TestCase
{
    use RefreshDatabase;

    private const EKANBAN = 'M13-STE-10101-00#66130-BZ010-00-KZ#00020#001-001#0#20240127#F-12#3';

    private const LABEL_OK = 'T 12 L 23 A_4_66130-BZ010_1';

    private const LABEL_WRONG = 'T 12 L 23 A_4_66130-BZ080_1';

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['name' => 'Ahmad Fatah']);
        $this->atWorkstation(Workstation::Adm);
        Part::factory()->create(['part_no' => '66130-BZ010', 'label_pattern' => '66130-BZ010'])
            ->keypoints()->create(['sequence' => 1, 'material' => 'Karton', 'packing_type' => 'TN-6', 'qty' => 1]);
    }

    public function test_matching_scan_returns_keypoints_and_label(): void
    {
        $response = $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_OK])
            ->assertOk()
            ->assertJsonPath('log.status', 'ok')
            ->assertJsonPath('locked', false)
            ->assertJsonPath('log.part.keypoints.0.material', 'Karton')
            ->assertJsonPath('today_count', 1);

        $log = PackingLog::sole();
        $this->assertStringStartsWith('M13-STE-1010166130-BZ010-00-KZ-', $log->casemark);
        $this->assertSame(20, $log->qty);

        $this->get($response->json('log.label_url'))
            ->assertOk()
            ->assertSee('Ahmad Fatah')
            ->assertSee('Module No')
            ->assertSee('M13-STE-10101')
            ->assertSee('66130-BZ010')
            ->assertSee('Checked:')
            ->assertSee('SPR ADM EXPORT Ver.2.0');

        $this->assertSame(1, $log->fresh()->print_count);
    }

    public function test_mismatch_locks_station_until_leader_unlocks(): void
    {
        $leader = User::factory()->admin('654321')->create(['nik' => '0627']);

        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_WRONG])
            ->assertOk()
            ->assertJsonPath('log.status', 'mismatch')
            ->assertJsonPath('locked', true);

        $this->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_OK])
            ->assertStatus(423);

        $this->postJson(route('packing.unlock'), ['nik' => '0627', 'pin' => '000000'])->assertStatus(422);
        $this->postJson(route('packing.unlock'), ['nik' => $this->operator->nik, 'pin' => '654321'])->assertStatus(422);

        $this->postJson(route('packing.unlock'), ['nik' => '0627', 'pin' => '654321', 'note' => 'Label diganti'])
            ->assertOk();

        $this->assertSame($leader->id, PackingLog::sole()->unlocked_by);

        $this->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_OK])
            ->assertOk()
            ->assertJsonPath('log.status', 'ok');
    }

    public function test_unregistered_part_is_reported(): void
    {
        $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), [
                'ekanban' => 'M13-STE-10101-00#99999-ZZ999-00-KZ#00010#001-001',
                'label' => 'A_1_99999-ZZ999_1',
            ])
            ->assertOk()
            ->assertJsonPath('log.status', ScanStatus::Unregistered->value)
            ->assertJsonPath('locked', false);
    }

    public function test_same_ekanban_cannot_be_packed_twice(): void
    {
        $this->actingAs($this->operator);
        $this->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_OK])->assertJsonPath('log.status', 'ok');

        $this->postJson(route('packing.scan'), ['ekanban' => strtolower(self::EKANBAN), 'label' => self::LABEL_OK])
            ->assertJsonPath('log.status', ScanStatus::Duplicate->value)
            ->assertJsonPath('log.label_url', null);
    }

    public function test_same_internal_label_cannot_be_scanned_twice_even_with_another_ekanban(): void
    {
        $this->actingAs($this->operator);
        $this->postJson(route('packing.scan'), ['ekanban' => self::EKANBAN, 'label' => self::LABEL_OK])->assertJsonPath('log.status', 'ok');

        $this->postJson(route('packing.scan'), ['ekanban' => str_replace('#001-001#', '#002-001#', self::EKANBAN), 'label' => self::LABEL_OK])
            ->assertJsonPath('log.status', ScanStatus::Duplicate->value)
            ->assertJsonPath('locked', false)
            ->assertJsonPath('log.label_url', null)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'LABEL INTERNAL SUDAH DISCAN'));
    }

    public function test_label_pattern_supports_wildcards(): void
    {
        $part = Part::factory()->make(['part_no' => '77350-0K080', 'label_pattern' => '77350-0K0??']);

        $this->assertTrue($part->matchesLabelPartNo('77350-0K081'));
        $this->assertFalse($part->matchesLabelPartNo('77350-0K18'));
        $this->assertFalse($part->matchesLabelPartNo(null));
    }

    public function test_special_tags_print_main_label_after_last_tag(): void
    {
        Part::factory()->withSpecialPacking(2)->create(['part_no' => '51783-BZ040', 'label_pattern' => '51783-BZ040']);

        $log = $this->actingAs($this->operator)
            ->postJson(route('packing.scan'), [
                'ekanban' => 'M13-STE-10101-00#51783-BZ040-00-KZ#00010#001-001',
                'label' => 'A_1_51783-BZ040_1',
            ])
            ->json('log');

        $this->postJson($log['special_tag_url'])->assertJsonPath('remaining', 1)->assertJsonPath('main_label_url', null);
        $this->postJson($log['special_tag_url'])->assertJsonPath('remaining', 0)->assertJsonPath('main_label_url', route('label.main', $log['id']));
        $this->postJson($log['special_tag_url'])->assertStatus(422);
    }
}

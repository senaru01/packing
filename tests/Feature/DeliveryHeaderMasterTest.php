<?php

namespace Tests\Feature;

use App\Enums\HeaderMatchRule;
use App\Enums\Workstation;
use App\Models\DeliveryHeader;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DeliveryHeaderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryHeaderMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_register_header_with_parts_from_textarea(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('delivery-headers.store'), [
                'destination' => '811c',
                'case_code' => 'c4',
                'box_no' => '108',
                'match_rule' => 'all',
                'is_active' => '1',
                'parts_text' => "47356-KK030-00 | Bracket flexible hose no.6\n\n68945-0K060-00\n68945-0K060-00",
            ])
            ->assertRedirect(route('delivery-headers.index'));

        $header = DeliveryHeader::with('parts')->sole();
        $this->assertSame(['811C', 'C4', '108'], [$header->destination, $header->case_code, $header->box_no]);
        $this->assertSame(['47356-KK030-00', '68945-0K060-00'], $header->parts->pluck('part_no')->all());
        $this->assertSame('BRACKET FLEXIBLE HOSE NO.6', $header->parts->first()->part_name);
    }

    public function test_header_key_must_be_unique_and_or_rule_needs_two_parts(): void
    {
        DeliveryHeader::factory()->withParts(['68946-0K060-00'])->create(['box_no' => '107']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('delivery-headers.store'), [
                'destination' => '811C',
                'case_code' => 'C4',
                'box_no' => '107',
                'match_rule' => 'any',
                'parts_text' => '46451-0K051-00',
            ])
            ->assertSessionHasErrors(['box_no', 'parts_text']);
    }

    public function test_admin_can_update_parts_and_operator_cannot_open_master(): void
    {
        $header = DeliveryHeader::factory()->anyPart()->withParts(['46451-0K051-00', '68948-0K050-00'])->create(['box_no' => '109']);

        $this->actingAs(User::factory()->create())->atWorkstation(Workstation::Delivery7l)->get(route('delivery-headers.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('delivery-headers.index'))->assertOk()->assertSee('68948-0K050-00');
        $this->actingAs($admin)->get(route('delivery-headers.edit', $header))->assertOk()->assertSee('46451-0K051-00');

        $this->put(route('delivery-headers.update', $header), [
            'destination' => '811C',
            'case_code' => 'C4',
            'box_no' => '109',
            'match_rule' => 'all',
            'is_active' => '1',
            'parts_text' => '68948-0K050-00',
        ])->assertRedirect(route('delivery-headers.index'));

        $header->refresh()->load('parts');
        $this->assertSame(HeaderMatchRule::All, $header->match_rule);
        $this->assertSame(['68948-0K050-00'], $header->parts->pluck('part_no')->all());
    }

    public function test_admin_can_change_delivery_check_time(): void
    {
        $admin = User::factory()->admin()->create();
        $this->assertSame(3, Setting::deliveryMinCheckSeconds());

        $this->actingAs($admin)->get(route('delivery-headers.index'))->assertOk()->assertSee('Jeda cek ilustrasi');
        $this->put(route('delivery-headers.settings'), ['min_check_seconds' => 5])->assertRedirect(route('delivery-headers.index'));
        $this->assertSame(5, Setting::deliveryMinCheckSeconds());

        $this->put(route('delivery-headers.settings'), ['min_check_seconds' => 99])->assertSessionHasErrors('min_check_seconds');
        $this->actingAs(User::factory()->create())->atWorkstation(Workstation::Delivery7l)
            ->put(route('delivery-headers.settings'), ['min_check_seconds' => 1])->assertForbidden();
        $this->assertSame(5, Setting::deliveryMinCheckSeconds());
    }

    public function test_header_code_is_parsed_from_the_end_of_the_barcode(): void
    {
        $this->assertSame(
            ['destination' => '811C', 'case_code' => 'C4', 'box_no' => '108'],
            DeliveryHeader::parseCode('5007-1-811C-AR-C4-108'),
        );
        $this->assertSame('053', DeliveryHeader::parseCode(' 5007-1-717C-A6-Y3-053 ')['box_no']);
        $this->assertNull(DeliveryHeader::parseCode('HDR-7L-0001'));
    }

    public function test_seeder_builds_master_from_manifest_and_box_109_has_one_part(): void
    {
        $this->seed(DeliveryHeaderSeeder::class);
        $this->seed(DeliveryHeaderSeeder::class);

        $this->assertSame(6, DeliveryHeader::count());
        $this->assertSame(
            ['47356-KK030-00', '68945-0K060-00', '68947-0K050-00'],
            DeliveryHeader::findForCode('5007-1-811C-DS-C4-108')->parts->pluck('part_no')->all(),
        );

        $box109 = DeliveryHeader::findForCode('5007-1-811C-AR-C4-109');
        $this->assertSame(HeaderMatchRule::All, $box109->match_rule);
        $this->assertSame(['68948-0K050-00'], $box109->parts->pluck('part_no')->all());

        // Part yang dikeluarkan dari master dihapus saat seeder dijalankan ulang.
        $box109->parts()->create(['part_no' => '46451-0K051-00']);
        $this->seed(DeliveryHeaderSeeder::class);
        $this->assertSame(['68948-0K050-00'], $box109->fresh()->parts->pluck('part_no')->all());
    }
}

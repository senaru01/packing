<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\Workstation;
use App\Models\Delivery;
use App\Models\DeliveryHeader;
use App\Models\DeliveryItem;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Delivery7lTest extends TestCase
{
    use RefreshDatabase;

    /** Barcode kanban header customer: supplier-destination-lot-case-box no. */
    private const HEADER = '5007-1-811C-AR-C4-108';

    private User $operator;

    private Part $partA;

    private Part $partB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create();
        $this->partA = Part::factory()->tmmin()->withSpecialPacking(2)->create([
            'part_no' => '51035-KK010',
            'label_pattern' => '51035-KK010',
            'kanban_code' => '51035KK0100052',
            'qty_per_box' => 20,
            'special_packing_qty' => 10,
        ]);
        $this->partB = Part::factory()->tmmin()->create([
            'part_no' => '52119-KK020',
            'label_pattern' => '52119-KK020',
            'kanban_code' => '52119KK0200052',
            'qty_per_box' => 15,
        ]);

        // Part no customer berakhiran -00, master part tanpa akhiran.
        DeliveryHeader::factory()->withParts(['51035-KK010-00', '52119-KK020-00'])->create(['box_no' => '108']);
    }

    /**
     * Bentuk stok seperti di Packing 7L: scan label internal lalu cetak semua label special.
     *
     * @return list<string> isi QR label stok yang tercetak
     */
    private function buildStock(Part $part, string $internalLabel): array
    {
        $logId = $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Export7l)
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => $internalLabel])
            ->assertJsonPath('log.status', 'ok')
            ->json('log.id');
        $log = PackingLog::findOrFail($logId);

        for ($tag = 1; $tag <= $log->specialTagTotal(); $tag++) {
            $this->postJson(route('packing.special-tag', $log))->assertOk();
        }

        return StockMovement::query()->where('packing_log_id', $log->id)->orderBy('tag_no')->pluck('qr_content')->all();
    }

    private function openHeader(string $header = self::HEADER): Delivery
    {
        $id = $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Delivery7l)
            ->postJson(route('delivery.header'), ['header' => $header])
            ->assertOk()
            ->json('delivery.id');

        return Delivery::findOrFail($id);
    }

    public function test_matching_kanban_child_prints_confirmation_and_reduces_stock(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $response = $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertOk()
            ->assertJsonPath('locked', false)
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('item.kanban_part_no', '51035-KK010')
            ->assertJsonPath('item.label_part_no', '51035-KK010')
            ->assertJsonPath('item.tag', '1/2')
            ->assertJsonPath('item.qty', 10)
            ->assertJsonPath('item.stock.bags', 1)
            ->assertJsonPath('item.stock.qty', 10)
            ->assertJsonPath('delivery.ok_count', 1)
            ->assertJsonPath('today_count', 1)
            // Label konfirmasi baru ada setelah header lengkap (1 label gabungan).
            ->assertJsonPath('item.label_url', null)
            ->assertJsonPath('delivery.label_url', null);

        $this->assertSame(['bags' => 1, 'qty' => 10], StockMovement::balanceFor($this->partA));
        $this->assertDatabaseHas('stock_movements', ['type' => 'out', 'bags' => -1, 'qty' => -10]);
    }

    public function test_kanban_child_can_be_matched_by_part_number_inside_the_qr(): void
    {
        $labels = $this->buildStock($this->partB, 'A 20 L 24 A_1_52119-KK020_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => 'TMMIN#52119-KK020#15#7L', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('item.qty', 15);
    }

    public function test_different_part_locks_station_until_admin_unlocks(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '52119KK0200052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'mismatch')
            ->assertJsonPath('locked', true)
            ->assertJsonPath('item.kanban_part_no', '52119-KK020')
            ->assertJsonPath('item.label_part_no', '51035-KK010');

        $this->assertSame(['bags' => 2, 'qty' => 20], StockMovement::balanceFor($this->partA));

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertStatus(423);

        $admin = User::factory()->admin('654321')->create();
        $this->postJson(route('delivery.unlock'), ['nik' => $admin->nik, 'pin' => '000000'])->assertStatus(422);
        $this->postJson(route('delivery.unlock'), ['nik' => $admin->nik, 'pin' => '654321', 'note' => 'salah ambil'])->assertOk();

        $this->assertDatabaseHas('delivery_items', ['status' => 'mismatch', 'unlocked_by' => $admin->id, 'unlock_note' => 'salah ambil']);
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok');
    }

    public function test_same_stock_label_cannot_be_shipped_twice(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])->assertJsonPath('item.status', 'ok');

        DeliveryHeader::factory()->withParts(['51035-KK010-00'])->create(['box_no' => '107']);
        $otherDelivery = $this->openHeader('5007-1-811C-AR-C4-107');
        $this->postJson(route('delivery.scan', $otherDelivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'shipped')
            ->assertJsonPath('locked', false)
            ->assertJsonPath('item.label_url', null);

        $this->assertSame(['bags' => 1, 'qty' => 10], StockMovement::balanceFor($this->partA));
    }

    public function test_unknown_label_and_non_7l_kanban_are_rejected_without_lock(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => 'A 20 L 24 A_1_51035-KK010_8'])
            ->assertJsonPath('item.status', DeliveryStatus::UnknownLabel->value)
            ->assertJsonPath('locked', false);

        $this->partB->update(['dock' => '8N']);
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '52119KK0200052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', DeliveryStatus::UnregisteredKanban->value)
            ->assertJsonPath('locked', false);

        $this->assertSame(['bags' => 2, 'qty' => 20], StockMovement::balanceFor($this->partA));
    }

    public function test_header_is_resumed_while_open_and_completes_automatically_when_all_master_parts_are_ok(): void
    {
        $labelsA = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $labelsB = $this->buildStock($this->partB, 'A 20 L 24 A_1_52119-KK020_8');
        $delivery = $this->openHeader();

        $this->assertSame($delivery->id, $this->openHeader()->id);
        $this->postJson(route('delivery.complete', $delivery))->assertStatus(422);

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labelsA[0]])
            ->assertJsonPath('completed', false)
            ->assertJsonPath('delivery.master.done', 1)
            ->assertJsonPath('delivery.master.required', 2)
            ->assertJsonPath('delivery.master.parts.0.done', true)
            ->assertJsonPath('delivery.master.parts.1.done', false);

        $this->postJson(route('delivery.complete', $delivery))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['header' => '52119-KK020-00']);

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '52119KK0200052', 'label' => $labelsB[0]])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('completed', true);

        $this->assertFalse($delivery->fresh()->isOpen());
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labelsA[1]])
            ->assertStatus(422);

        // Lot lain ber-barcode sama: header yang sudah selesai dibuka lagi sebagai pengiriman baru.
        $this->assertNotSame($delivery->id, $this->openHeader()->id);
    }

    public function test_header_must_be_registered_in_master_header(): void
    {
        $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Delivery7l)
            ->postJson(route('delivery.header'), ['header' => '5007-1-811C-AR-C4-999'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['header' => 'Box 999']);

        $this->postJson(route('delivery.header'), ['header' => 'HDR-7L-0001'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['header' => 'bukan kanban header']);

        DeliveryHeader::query()->where('box_no', '108')->update(['is_active' => false]);
        $this->postJson(route('delivery.header'), ['header' => self::HEADER])->assertStatus(422);

        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_part_outside_master_header_locks_station(): void
    {
        $partC = Part::factory()->tmmin()->create([
            'part_no' => '68948-0K050',
            'label_pattern' => '68948-0K050',
            'kanban_code' => '689480K0500052',
            'qty_per_box' => 10,
        ]);
        $labels = $this->buildStock($partC, 'A 20 L 24 A_1_68948-0K050_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '689480K0500052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', DeliveryStatus::NotInHeader->value)
            ->assertJsonPath('locked', true);

        $this->assertSame(['bags' => 1, 'qty' => 10], StockMovement::balanceFor($partC));
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '689480K0500052', 'label' => $labels[0]])
            ->assertStatus(423);
    }

    public function test_part_already_complete_in_header_is_rejected_without_lock(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])->assertJsonPath('item.status', 'ok');
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[1]])
            ->assertJsonPath('item.status', DeliveryStatus::HeaderPartDone->value)
            ->assertJsonPath('locked', false)
            ->assertJsonPath('message', 'Kanban part 51035-KK010 sudah ready. Silakan scan kanban untuk item selanjutnya: 52119-KK020-00.');

        $this->assertSame(['bags' => 1, 'qty' => 10], StockMovement::balanceFor($this->partA));
    }

    public function test_special_part_without_header_is_opened_from_its_kanban_and_confirmed_with_stock_label(): void
    {
        $special = Part::factory()->tmmin()->create([
            'part_no' => '48824-0K010',
            'label_pattern' => '48824-0K010',
            'kanban_code' => '488240K0100052',
            'qty_per_box' => 20,
            'ships_without_header' => true,
        ]);
        $labels = $this->buildStock($special, 'A 20 L 24 A_1_48824-0K010_8');

        $response = $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Delivery7l)
            ->postJson(route('delivery.header'), ['header' => '488240K0100052'])
            ->assertOk()
            ->assertJsonPath('delivery.without_header', true)
            ->assertJsonPath('delivery.standalone_kanban', '488240K0100052')
            ->assertJsonPath('delivery.master.parts.0.part_no', '48824-0K010');
        $delivery = Delivery::findOrFail($response->json('delivery.id'));

        // Kanban special discan di kolom header: label stok baru boleh discan setelah jeda cek ilustrasi (default 3 detik).
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '488240K0100052', 'label' => $labels[0]])
            ->assertStatus(422)
            ->assertJsonPath('too_fast', true);
        $this->travel(3)->seconds();

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '488240K0100052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('completed', true);

        $this->assertFalse($delivery->fresh()->isOpen());
        $this->assertSame(['bags' => 0, 'qty' => 0], StockMovement::balanceFor($special));
    }

    public function test_without_header_delivery_rejects_other_parts_and_header_parts_need_their_header(): void
    {
        $special = Part::factory()->tmmin()->create([
            'part_no' => '89667-0K310',
            'label_pattern' => '89667-0K310',
            'kanban_code' => '896670K3100052',
            'ships_without_header' => true,
        ]);

        // Part yang punya kanban header tidak boleh dibuka langsung dari kanban child-nya.
        $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Delivery7l)
            ->postJson(route('delivery.header'), ['header' => '51035KK0100052'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['header' => 'wajib pakai kanban header']);

        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader($special->kanban_code);

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', DeliveryStatus::NotInHeader->value)
            ->assertJsonPath('locked', true);

        $this->assertTrue($delivery->fresh()->isOpen());
    }

    public function test_export_child_kanban_qr_is_matched_by_part_number_position(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), [
            'kanban' => 'KBN1261447652      51035KK0100000650001           807B938W51035KK01000A64789202612009170000056',
            'label' => $labels[0],
        ])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('item.kanban_part_no', '51035-KK010');

        // Part no di QR tidak terdaftar sebagai part 7L: ditampilkan dalam format part no.
        $this->postJson(route('delivery.scan', $delivery), [
            'kanban' => 'KBN1261447652      827150DM600000650001           807B938W827150DM6000A64789202612009170000056',
            'label' => $labels[1],
        ])
            ->assertJsonPath('item.status', DeliveryStatus::UnregisteredKanban->value)
            ->assertJsonPath('item.kanban_part_no', '82715-0DM60');
    }

    public function test_one_combined_confirmation_label_per_header_lists_every_kanban_child(): void
    {
        $this->partA->update(['cycle_time_seconds' => 5]);
        $this->partB->update(['cycle_time_seconds' => 3]);
        $labelsA = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $labelsB = $this->buildStock($this->partB, 'A 20 L 24 A_1_52119-KK020_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.scan', $delivery), [
            'kanban' => 'KBN1261447652      51035KK0100000650001           807B938W51035KK01000A64789202612009170000056',
            'label' => $labelsA[0],
        ])->assertJsonPath('item.status', 'ok');

        $response = $this->postJson(route('delivery.scan', $delivery), [
            'kanban' => 'KBN1261447652      52119KK0200000650001           807B938W52119KK02000A64789202612009170000057',
            'label' => $labelsB[0],
        ])
            ->assertJsonPath('completed', true)
            ->assertJsonPath('delivery.cycle_time', 5)
            ->assertJsonPath('delivery.label_url', route('delivery.header-label', $delivery));

        $this->get($response->json('delivery.label_url').'?print=0')
            ->assertOk()
            ->assertSee(self::HEADER)
            ->assertSee('2 Kanban Child')
            ->assertSee('KBN1261447652 51035KK010')
            ->assertSee('KBN1261447652 52119KK020')
            ->assertDontSee('0000650001')
            ->assertSee($labelsA[0])
            ->assertSee($labelsB[0])
            ->assertSee($this->operator->name)
            ->assertSee('Jam Pengecekan');

        // Cetak ulang dari salah satu kanban child = label gabungan yang sama, print count semua child naik.
        $this->get($response->json('item.label_url'))->assertOk()->assertSee('KBN1261447652 51035KK010');
        $this->assertSame([1, 1], DeliveryItem::query()->orderBy('id')->pluck('print_count')->all());

        $items = $delivery->okItems()->with('part')->oldest('id')->get();
        $this->assertStringContainsString('#D7L'.$delivery->id.'#51035-KK010/10;52119-KK020/15#', $delivery->fresh()->confirmationQrContent($items));
    }

    public function test_kanban_child_scan_shows_part_illustration_and_label_must_wait_check_time(): void
    {
        $this->partA->update(['illustration' => 'parts/tmmin/51035-KK010-7L-A.jpg']);
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();
        $kanban = 'KBN1261447652      51035KK0100000650001           807B938W51035KK01000A64789202612009170000056';

        $this->postJson(route('delivery.kanban', $delivery), ['kanban' => $kanban])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('part.part_no', '51035-KK010')
            ->assertJsonPath('part.illustration_url', '/storage/parts/tmmin/51035-KK010-7L-A.jpg')
            ->assertJsonPath('min_check_seconds', 3);

        // Label discan < 3 detik setelah kanban: ditolak tanpa mencatat scan.
        $this->travel(2)->seconds();
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => $kanban, 'label' => $labels[0]])
            ->assertStatus(422)
            ->assertJsonPath('too_fast', true)
            ->assertJsonPath('message', 'Pastikan cek part sesuai ilustrasi sebelum scan label. Tunggu 1 detik lagi.');
        $this->assertDatabaseCount('delivery_items', 0);

        $this->travel(1)->seconds();
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => $kanban, 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok');

        // Kanban part yang sudah OK: langsung diberi tahu saat scan kanban, tanpa gambar & tanpa catatan scan.
        $this->postJson(route('delivery.kanban', $delivery), ['kanban' => $kanban])
            ->assertJsonPath('status', DeliveryStatus::HeaderPartDone->value)
            ->assertJsonPath('message', 'Kanban part 51035-KK010 sudah ready. Silakan scan kanban untuk item selanjutnya: 52119-KK020-00.');
        $this->assertDatabaseCount('delivery_items', 1);
    }

    public function test_check_time_follows_setting_from_master_header(): void
    {
        Setting::setDeliveryMinCheckSeconds(0);
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();

        $this->postJson(route('delivery.kanban', $delivery), ['kanban' => '51035KK0100052'])->assertJsonPath('min_check_seconds', 0);
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok');
    }

    public function test_special_part_without_header_opens_from_export_child_kanban_qr(): void
    {
        $special = Part::factory()->tmmin()->create([
            'part_no' => '48824-0K010',
            'label_pattern' => '48824-0K010',
            'kanban_code' => '488240K0100052',
            'qty_per_box' => 20,
            'ships_without_header' => true,
        ]);
        $labels = $this->buildStock($special, 'A 20 L 24 A_1_48824-0K010_8');
        $kanban = 'KBN1261447652      488240K0100000650001           807B938W488240K01000AR3881202612009170000056';

        $response = $this->actingAs($this->operator)
            ->atWorkstation(Workstation::Delivery7l)
            ->postJson(route('delivery.header'), ['header' => $kanban])
            ->assertOk()
            ->assertJsonPath('delivery.without_header', true)
            ->assertJsonPath('delivery.master.parts.0.part_no', '48824-0K010');

        $this->travel(3)->seconds();
        $this->postJson(route('delivery.scan', $response->json('delivery.id')), ['kanban' => $response->json('delivery.standalone_kanban'), 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('completed', true);
    }

    public function test_or_header_is_complete_with_either_part(): void
    {
        DeliveryHeader::factory()->anyPart()->withParts(['51035-KK010-00', '52119-KK020-00'])->create(['box_no' => '109']);
        $labels = $this->buildStock($this->partB, 'A 20 L 24 A_1_52119-KK020_8');
        $delivery = $this->openHeader('5007-1-811C-DM-C4-109');

        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '52119KK0200052', 'label' => $labels[0]])
            ->assertJsonPath('item.status', 'ok')
            ->assertJsonPath('completed', true);

        $this->assertFalse($delivery->fresh()->isOpen());
    }

    public function test_delivery_page_resumes_open_header(): void
    {
        $this->openHeader();

        $this->actingAs($this->operator)
            ->get(route('delivery.index'))
            ->assertOk()
            ->assertSee('Scan QR Kanban Header')
            ->assertSee(self::HEADER);
    }

    public function test_operator_cannot_print_confirmation_of_another_operator(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]]);
        $item = DeliveryItem::firstOrFail();

        $this->actingAs(User::factory()->create())->get(route('delivery.label', $item))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('delivery.label', $item).'?print=0')->assertOk();
    }

    public function test_report_7l_shows_stock_movement_and_exports_csv(): void
    {
        $labels = $this->buildStock($this->partA, 'A 20 L 24 A_1_51035-KK010_8');
        $delivery = $this->openHeader();
        $this->postJson(route('delivery.scan', $delivery), ['kanban' => '51035KK0100052', 'label' => $labels[0]]);

        $this->actingAs($this->operator)->get(route('report-7l.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('report-7l.index'))
            ->assertOk()
            ->assertSee('Report Export 7L')
            ->assertSee('51035-KK010')
            ->assertSee(self::HEADER)
            ->assertViewHas('totals', fn (array $totals): bool => $totals['in_bags'] === 2 && $totals['out_bags'] === 1 && $totals['close_bags'] === 1);

        $csv = $this->actingAs($admin)->get(route('report-7l.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString(self::HEADER, $csv);
        $this->assertStringContainsString('51035-KK010', $csv);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\LabelType;
use App\Enums\TraceApp;
use App\Enums\Workstation;
use App\Models\Delivery;
use App\Models\LabelPrint;
use App\Models\PackingLog;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WeighingPart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private const LABEL = 'AMC 04 L 26 N_92_51035-KK010_7_QC';

    private const CHILD_KANBAN = 'KBN1261447652      510350KK100000650001';

    private User $operator;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['name' => 'Operator 7L']);
        $this->admin = User::factory()->admin()->create();
        Part::factory()->tmmin()->withSpecialPacking(2)->create([
            'part_no' => '51035-KK010', 'label_pattern' => '51035-KK010', 'dock' => '7L', 'qty_per_box' => 20, 'special_packing_qty' => 10,
        ]);
    }

    /**
     * Packing 7L 2 label stok, label pertama dikirim di header 5007-1-AR-001-01-053.
     */
    private function packAndShipFirstLabel(): PackingLog
    {
        $id = $this->actingAs($this->operator)->atWorkstation(Workstation::Export7l)
            ->postJson(route('packing.scan'), ['line' => 'export7l', 'label' => self::LABEL])
            ->json('log.id');
        $log = PackingLog::findOrFail($id);
        $this->actingAs($this->operator)->postJson(route('packing.special-tag', $log))->assertOk();
        $this->actingAs($this->operator)->postJson(route('packing.special-tag', $log))->assertOk();

        $stockIn = $log->stockMovements()->where('tag_no', 1)->firstOrFail();
        $delivery = Delivery::create(['user_id' => $this->operator->id, 'header_raw' => '5007-1-AR-001-01-053', 'header_code' => '5007-1-AR-001-01-053', 'status' => Delivery::STATUS_OPEN]);
        $item = $delivery->items()->create([
            'user_id' => $this->operator->id, 'part_id' => $log->part_id, 'stock_movement_id' => $stockIn->id, 'status' => DeliveryStatus::Ok,
            'kanban_raw' => self::CHILD_KANBAN, 'label_raw' => $stockIn->qr_content, 'qty' => 10,
        ]);
        $item->stockOut()->create([
            'part_id' => $log->part_id, 'source_movement_id' => $stockIn->id, 'user_id' => $this->operator->id,
            'type' => StockMovement::TYPE_OUT, 'tag_no' => 1, 'bags' => -1, 'qty' => -10, 'qr_content' => $stockIn->qr_content,
        ]);

        return $log;
    }

    public function test_search_by_child_kanban_finds_the_packing_scan(): void
    {
        $log = $this->packAndShipFirstLabel();

        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['q' => 'KBN1261447652']))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->pluck('id')->all() === [$log->id] && $logs->first()->shipped_count === 1 && $logs->first()->labels_count === 2)
            ->assertViewHas('deliveryItems', fn ($items): bool => $items->count() === 1);
    }

    public function test_search_by_internal_label_and_stock_label_qr(): void
    {
        $log = $this->packAndShipFirstLabel();
        $stockQr = $log->stockMovements()->where('tag_no', 2)->value('qr_content');

        foreach (['N_92_51035-KK010_7', $stockQr] as $query) {
            $this->actingAs($this->admin)
                ->get(route('tracking.index', ['q' => $query]))
                ->assertViewHas('logs', fn ($logs): bool => $logs->pluck('id')->all() === [$log->id]);
        }
    }

    public function test_detail_shows_paired_label_print_and_shipment_times(): void
    {
        $log = $this->packAndShipFirstLabel();

        $this->actingAs($this->admin)
            ->get(route('tracking.show', $log))
            ->assertOk()
            ->assertSee(self::LABEL)
            ->assertSee('5007-1-AR-001-01-053')
            ->assertSee('KBN1261447652 510350KK10')
            ->assertSee('Masih stok');
    }

    public function test_tmmin_detail_shows_kanban_and_first_print(): void
    {
        Part::factory()->tmmin()->create(['part_no' => '53741-KK010', 'label_pattern' => '53741-KK010', 'kanban_code' => '537410K0100062', 'qty_per_box' => 100]);
        $id = $this->actingAs($this->operator)->atWorkstation(Workstation::Tmmin)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => '537410K0100062', 'label' => 'A_1_53741-KK010_1'])
            ->json('log.id');
        $log = PackingLog::findOrFail($id);
        $this->actingAs($this->operator)->get(route('label.main', $log))->assertOk();

        $this->actingAs($this->admin)
            ->get(route('tracking.show', $log))
            ->assertOk()
            ->assertSee('537410K0100062')
            ->assertSee('Label box dicetak 1×');
        $this->assertNotNull($log->refresh()->first_printed_at);
    }

    public function test_search_finds_weighing_scans(): void
    {
        WeighingPart::factory()->create(['kanban_code' => '53741KK0100062', 'part_no' => '53741-KK010', 'label_pattern' => '53741-KK010', 'weight_min' => 1, 'weight_max' => 2]);
        $this->actingAs($this->operator)->atWorkstation(Workstation::Weighing)
            ->postJson(route('weighing.scan'), ['kanban' => '53741KK0100062', 'label' => 'A_9_53741-KK010_1'])
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['q' => 'A_9_53741']))
            ->assertOk()
            ->assertViewHas('weighingLogs', fn ($logs): bool => $logs->count() === 1)
            ->assertSee('Timbang TMMIN');
    }

    public function test_every_box_and_child_label_print_is_traced_with_its_kanban_pair(): void
    {
        Part::factory()->tmmin()->withSpecialPacking(2)->create([
            'part_no' => '89668-0K200', 'label_pattern' => '89668-0K200', 'kanban_code' => '896680K2000052', 'qty_per_box' => 20, 'special_packing_qty' => 10,
        ]);
        $id = $this->actingAs($this->operator)->atWorkstation(Workstation::Tmmin)
            ->postJson(route('packing.scan'), ['line' => 'tmmin', 'ekanban' => '896680K2000052', 'label' => 'A_5_89668-0K200_1'])
            ->json('log.id');
        $log = PackingLog::findOrFail($id);

        foreach ([1, 2] as $tag) {
            $this->postJson(route('packing.special-tag', $log))->assertJsonPath('tag_no', $tag);
            $this->get(route('label.special', [$log, $tag]))->assertOk();
        }
        $this->get(route('label.main', $log))->assertOk();
        $this->actingAs($this->admin)->get(route('label.main', $log))->assertOk();
        // Pratinjau (print=0) tidak dihitung sebagai cetak.
        $this->get(route('label.special', [$log, 1]).'?print=0')->assertOk();

        $prints = LabelPrint::query()->orderBy('id')->get();
        $this->assertSame(['child', 'child', 'box', 'box'], $prints->pluck('type')->map->value->all());
        $this->assertSame([1, 1, 1, 2], $prints->pluck('print_no')->all());
        $this->assertSame([$this->operator->id, $this->operator->id, $this->operator->id, $this->admin->id], $prints->pluck('user_id')->all());
        $this->assertTrue($prints->every(fn (LabelPrint $print): bool => $print->app === TraceApp::Tmmin && $print->kanban_raw === '896680K2000052' && $print->label_raw === 'A_5_89668-0K200_1'));
        $this->assertSame($log->specialTagQrContent(2), $prints[1]->qr_content);

        // QR label anakan ADM / TMMIN (tanpa stok) tetap bisa ditelusuri ke kanban pasangannya.
        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['q' => $log->specialTagQrContent(2)]))
            ->assertViewHas('logs', fn ($logs): bool => $logs->pluck('id')->all() === [$log->id]);

        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['tab' => 'print', 'app' => 'tmmin']))
            ->assertOk()
            ->assertViewHas('prints', fn ($prints): bool => $prints->total() === 4)
            ->assertSee('Label Anakan #2')
            ->assertSee('cetak ulang ke-2');

        $this->actingAs($this->admin)
            ->get(route('tracking.show', $log))
            ->assertSee('Jejak Cetak Label')
            ->assertSee('Label Box');
    }

    public function test_confirmation_label_print_is_traced(): void
    {
        $log = $this->packAndShipFirstLabel();
        $delivery = Delivery::firstOrFail();
        $delivery->update(['status' => Delivery::STATUS_COMPLETED, 'completed_at' => now()]);

        $this->actingAs($this->operator)->atWorkstation(Workstation::Delivery7l)
            ->get(route('delivery.header-label', $delivery))
            ->assertOk();

        $print = LabelPrint::sole();
        $this->assertSame(LabelType::Confirmation, $print->type);
        $this->assertSame(TraceApp::Delivery7l, $print->app);
        $this->assertSame('5007-1-AR-001-01-053', $print->kanban_raw);
        $this->assertSame('51035-KK010', $print->part_no);
        $this->assertStringContainsString($log->stockMovements()->where('tag_no', 1)->value('qr_content'), $print->label_raw);

        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['tab' => 'print', 'q' => '5007-1-AR-001']))
            ->assertViewHas('prints', fn ($prints): bool => $prints->total() === 1)
            ->assertSee('Label Selesai Konfirmasi');
    }

    public function test_app_filter_limits_scan_history(): void
    {
        $this->packAndShipFirstLabel();

        $this->actingAs($this->admin)
            ->get(route('tracking.index', ['app' => 'delivery7l']))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 0)
            ->assertViewHas('deliveryItems', fn ($items): bool => $items->count() === 1)
            ->assertSee('History &amp; Tracer', false);
    }

    public function test_operator_cannot_open_tracking(): void
    {
        $this->actingAs($this->operator)->atWorkstation(Workstation::Tmmin)
            ->get(route('tracking.index'))
            ->assertForbidden();
    }
}
